<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Pure-PHP PDF Header & Footer Branding Stamper.
 *
 * Applies the official HJPARAM Image 1 Header (logo, complete Journal Name,
 * "HJPARAM Intellectual Services & Technology | Open Access | Peer Reviewed",
 * ISSN, Vol/Issue/Month/Year/pp., DOI, and blue rule) and Image 2 Footer
 * (https://hjparam.com, CC BY 4.0 copyright, Page X of Y) onto any uploaded PDF
 * (supporting both classic xref PDF 1.3/1.4 and compressed XRef/ObjStm PDF 1.5+).
 */
class PdfHeaderFooterService
{
    protected const STAMPER_VERSION = 'stamp_v11';

    /**
     * Normalize any bi-monthly, quarterly, or abbreviated month string
     * (e.g. "Oct–Nov", "Sep - Oct", "Nov-Dec", "Jan - Mar (Q1)", "Feb")
     * to a single full English month name (e.g. "October", "September", "November").
     */
    public static function normalizeSingleMonth(string $month): string
    {
        $clean = trim($month);
        if ($clean === '' || strcasecmp($clean, 'Regular') === 0) {
            return $clean;
        }

        // Remove parenthetical tags like (Q1), (Q2), etc.
        $clean = trim(preg_replace('/\([^)]*\)/', '', $clean));

        // Take only the first month token if separated by -, –, —, /, &, or "to"
        $parts = preg_split('/\s*(?:[\x{2013}\x{2014}\-\/&]|\bto\b)\s*/iu', $clean);
        $first = trim($parts[0] ?? $clean);

        $map = [
            'jan' => 'January', 'january' => 'January',
            'feb' => 'February', 'february' => 'February',
            'mar' => 'March', 'march' => 'March',
            'apr' => 'April', 'april' => 'April',
            'may' => 'May',
            'jun' => 'June', 'june' => 'June',
            'jul' => 'July', 'july' => 'July',
            'aug' => 'August', 'august' => 'August',
            'sep' => 'September', 'sept' => 'September', 'september' => 'September',
            'oct' => 'October', 'october' => 'October',
            'nov' => 'November', 'november' => 'November',
            'dec' => 'December', 'december' => 'December',
        ];

        $key = strtolower(rtrim($first, '.'));
        if (isset($map[$key])) {
            return $map[$key];
        }

        // Fallback: match leading 3-letter month prefix
        $prefix = substr($key, 0, 3);
        if (isset($map[$prefix])) {
            return $map[$prefix];
        }

        return $first !== '' ? $first : $clean;
    }

    protected string $pdf = '';
    protected array $xref = [];
    protected array $objStmCache = [];
    protected array $trailer = [];
    protected bool $usesXrefStream = false;
    protected bool $usedFallbackScan = false;
    protected int $lastXrefOffset = 0;

    /**
     * Stamp a PDF file on disk and return path to cached stamped PDF (or null on skip/failure).
     */
    public static function stampFile(string $pdfPath, array $meta): ?string
    {
        if (empty($pdfPath) || !file_exists($pdfPath) || !is_readable($pdfPath)) {
            return null;
        }
        $bytes = @file_get_contents($pdfPath);
        if (!$bytes || !str_contains(substr($bytes, 0, 1024), '%PDF-')) {
            return null;
        }

        $hash = md5($pdfPath . '_' . filemtime($pdfPath) . '_' . filesize($pdfPath) . '_' . json_encode($meta));
        return self::stampWithCache($bytes, $hash, $meta);
    }

    /**
     * Stamp raw PDF binary bytes and return path to cached stamped PDF (or null on skip/failure).
     */
    public static function stampBinary(string $pdfBytes, array $meta): ?string
    {
        if (empty($pdfBytes) || !str_contains(substr($pdfBytes, 0, 1024), '%PDF-')) {
            return null;
        }

        $hash = md5(md5($pdfBytes) . '_' . json_encode($meta));
        return self::stampWithCache($pdfBytes, $hash, $meta);
    }

    protected static function stampWithCache(string $pdfBytes, string $hash, array $meta): ?string
    {
        try {
            $cacheDir = storage_path('app/private/articles/pdf');
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            $cached = $cacheDir . '/' . self::STAMPER_VERSION . '_' . $hash . '.pdf';
            if (file_exists($cached) && filesize($cached) > 500) {
                return $cached;
            }

            $svc = new self();
            $stamped = $svc->applyOverlay($pdfBytes, $meta);
            if ($stamped && str_starts_with($stamped, '%PDF-')) {
                @file_put_contents($cached, $stamped);
                if (file_exists($cached) && filesize($cached) > 500) {
                    return $cached;
                }
                $tmp = sys_get_temp_dir() . '/' . self::STAMPER_VERSION . '_' . $hash . '.pdf';
                @file_put_contents($tmp, $stamped);
                if (file_exists($tmp) && filesize($tmp) > 500) {
                    return $tmp;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('PdfHeaderFooterService skipped stamping: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Apply Image 1 header & Image 2 footer overlay via incremental PDF update.
     */
    public function applyOverlay(string $pdfBytes, array $meta): ?string
    {
        $pdfStart = strpos(substr($pdfBytes, 0, 1024), '%PDF-');
        $this->pdf = ($pdfStart !== false && $pdfStart > 0) ? substr($pdfBytes, $pdfStart) : $pdfBytes;
        $this->xref = [];
        $this->objStmCache = [];
        $this->trailer = [];
        $this->usesXrefStream = false;
        $this->usedFallbackScan = false;
        $this->lastXrefOffset = 0;

        if (!$this->parseXrefChain()) {
            if (!$this->scanObjectsFallback()) {
                Log::warning('PdfHeaderFooterService: Could not parse PDF xref or recover object table.');
                return null;
            }
            $this->usedFallbackScan = true;
        }

        // Skip encrypted PDFs (cannot append unencrypted streams into encrypted documents)
        if (!empty($this->trailer['Encrypt'])) {
            Log::warning('PdfHeaderFooterService: Skipping encrypted PDF (/Encrypt present).');
            return null;
        }

        $rootRef = $this->trailer['Root'] ?? null;
        if (!$rootRef || !preg_match('/(\d+)\s+\d+\s+R/', $rootRef, $rm)) {
            Log::warning('PdfHeaderFooterService: Missing /Root catalog reference.');
            return null;
        }
        $catalogId = (int) $rm[1];
        $catalogDict = $this->readObjectDict($catalogId);
        if (!$catalogDict || empty($catalogDict['Pages']) || !preg_match('/(\d+)\s+\d+\s+R/', $catalogDict['Pages'], $pm)) {
            Log::warning('PdfHeaderFooterService: Missing /Pages tree root in Catalog.');
            return null;
        }

        $pagesRootId = (int) $pm[1];
        $pages = [];
        $this->collectPages($pagesRootId, [], $pages);
        if (empty($pages)) {
            Log::warning('PdfHeaderFooterService: No pages found in /Pages tree.');
            return null;
        }

        $nextId = max(array_keys($this->xref) ?: [1]) + 1;
        $newObjects = [];

        // Shared Font XObjects
        $f1Id = $nextId++;
        $newObjects[$f1Id] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $f2Id = $nextId++;
        $newObjects[$f2Id] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        // Shared Logo XObject
        $logoId = null;
        $logoInfo = $this->loadLogoJpeg();
        if ($logoInfo) {
            $logoId = $nextId++;
            $newObjects[$logoId] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $logoInfo['w'],
                $logoInfo['h'],
                strlen($logoInfo['data']),
                $logoInfo['data']
            );
        }

        $qWrapperCache = [];
        $totalPages = count($pages);
        $updatedResourcesCache = [];

        foreach ($pages as $idx => $page) {
            $pageNum = $idx + 1;
            $rotate = (int) ($page['Rotate'] ?? 0);
            if ($rotate % 360 !== 0) {
                continue; // Leave landscape-rotated pages untouched
            }

            $box = $page['CropBox'] ?? ($page['MediaBox'] ?? [0.0, 0.0, 595.28, 841.89]);
            if (count($box) < 4) {
                continue;
            }
            $x0 = (float) $box[0];
            $y0 = (float) $box[1];
            $x1 = (float) $box[2];
            $y1 = (float) $box[3];
            if (($x1 - $x0) < 300 || ($y1 - $y0) < 400) {
                continue;
            }

            // Expand /Contents (handling single ref, array of refs, or indirect array object)
            $contentRefs = $this->resolveContentStreamRefs((string) ($page['ContentsRaw'] ?? ''));

            // Analyze original streams for legacy headers/footers, excess top whitespace, and exact q/Q balance
            $analysis = $this->analyzePageStreams($contentRefs, $x0, $y0, $x1, $y1);
            $openQNeeded = max(1, 1 - $analysis['minQDepth']);
            $finalEndDepth = $openQNeeded + $analysis['endQDepth'];
            $closeQPrefix = str_repeat("Q\n", max(1, $finalEndDepth));

            $shiftY = 0.0;
            $bodyTopY = $analysis['bodyTopY'] ?? null;
            if (!empty($analysis['hasSafetyTop']) && $bodyTopY !== null && $bodyTopY < ($y1 - 72.0)) {
                $shiftY = min(80.0, ($y1 - 69.5) - $bodyTopY);
                if ($shiftY < 2.0) {
                    $shiftY = 0.0;
                }
            }

            if ($shiftY > 0.0) {
                $pageQId = $nextId++;
                $qBody = str_repeat("q\n", $openQNeeded) . sprintf("1 0 0 1 0 %.2F cm\n", $shiftY);
                $newObjects[$pageQId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($qBody), $qBody);
            } else {
                if (!isset($qWrapperCache[$openQNeeded])) {
                    $qId = $nextId++;
                    $qBody = str_repeat("q\n", $openQNeeded);
                    $newObjects[$qId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($qBody), $qBody);
                    $qWrapperCache[$openQNeeded] = $qId;
                }
                $pageQId = $qWrapperCache[$openQNeeded];
            }

            $effHeaderMaskBot = $analysis['headerMaskBottom'];
            if ($shiftY > 0.0 && $effHeaderMaskBot !== null) {
                $effHeaderMaskBot = min($y1 - 65.0, $effHeaderMaskBot + $shiftY);
                if ($bodyTopY !== null) {
                    $shiftedBodyTop = $bodyTopY + $shiftY;
                    $effHeaderMaskBot = max($effHeaderMaskBot, $shiftedBodyTop + 1.5);
                }
            } elseif (empty($analysis['hasSafetyTop'])) {
                // On Page 2+ body pages, never let the white-out header mask clip top ascenders of Line 1
                $p2Top = $analysis['page2BodyTop'] ?? null;
                if ($p2Top !== null && $p2Top > ($y1 - 67.0)) {
                    $safeLimit = min($y1 - 57.5, $p2Top + 2.0);
                    $effHeaderMaskBot = ($effHeaderMaskBot !== null) ? max($effHeaderMaskBot, $safeLimit) : $safeLimit;
                }
            }
            $effFooterMaskTop = $analysis['footerMaskTop'];
            if ($shiftY > 0.0) {
                $effFooterMaskTop = max($y0 + 46.0, ($effFooterMaskTop ?? ($y0 + 46.0)) + $shiftY + 2.0);
            }

            $overlayStream = "\n" . $closeQPrefix . "q\n"
                . $this->buildOverlayStream($x0, $y0, $x1, $y1, $pageNum, $totalPages, $meta, $logoInfo, $effHeaderMaskBot, $effFooterMaskTop, $shiftY > 0.0)
                . "\nQ\n";
            $overlayId = $nextId++;
            $compressed = function_exists('gzcompress') ? @gzcompress($overlayStream, 9) : false;
            if ($compressed !== false && strlen($compressed) < strlen($overlayStream)) {
                $newObjects[$overlayId] = sprintf("<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream", strlen($compressed), $compressed);
            } else {
                $newObjects[$overlayId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($overlayStream), $overlayStream);
            }

            if (!empty($contentRefs)) {
                $newContentsVal = '[' . "{$pageQId} 0 R " . implode(' ', $contentRefs) . " {$overlayId} 0 R" . ']';
            } else {
                $newContentsVal = "[{$overlayId} 0 R]";
            }

            // Update /Resources (either inline or indirect reference)
            $resRaw = $page['ResourcesRaw'] ?? '<< >>';
            $newResVal = null;
            if (preg_match('/^\s*(\d+)\s+\d+\s+R\s*$/', $resRaw, $rmRes)) {
                $resObjId = (int) $rmRes[1];
                if (!isset($updatedResourcesCache[$resObjId])) {
                    $origResBody = $this->readRawObjectBody($resObjId);
                    $mergedRes = $this->mergeOverlayResources($origResBody ?: '<< >>', $f1Id, $f2Id, $logoId);
                    $newObjects[$resObjId] = $mergedRes;
                    $updatedResourcesCache[$resObjId] = true;
                }
                $newResVal = "{$resObjId} 0 R";
            } else {
                $newResVal = $this->mergeOverlayResources($resRaw, $f1Id, $f2Id, $logoId);
            }

            // Rewrite Page object dict with updated /Contents and /Resources
            $origPageBody = $this->readRawObjectBody($page['id']);
            if (!$origPageBody) {
                continue;
            }
            $newPageBody = $this->replaceDictEntry($origPageBody, 'Contents', $newContentsVal);
            $newPageBody = $this->replaceDictEntry($newPageBody, 'Resources', $newResVal);
            $newObjects[$page['id']] = $newPageBody;
        }

        if (empty($updatedResourcesCache) && count($newObjects) <= ($logoId ? 4 : 3)) {
            Log::warning('PdfHeaderFooterService: No updatable pages modified.');
            return null;
        }

        return $this->appendIncrementalUpdate($newObjects, $nextId);
    }

    // =========================================================================
    // OVERLAY DRAWING (IMAGE 1 HEADER & IMAGE 2 FOOTER)
    // =========================================================================

    protected function buildOverlayStream(float $x0, float $y0, float $x1, float $y1, int $pageNum, int $totalPages, array $meta, ?array $logoInfo, ?float $dynamicMaskBottom = null, ?float $dynamicFooterMaskTop = null, bool $allowDeeperFooterMask = false): string
    {
        $out = '';
        $pageW = $x1 - $x0;
        $marginL = min(54.0, max(36.0, $pageW * 0.09));
        $marginR = min(54.0, max(36.0, $pageW * 0.09));
        $xLeft = $x0 + $marginL;
        $xRight = $x1 - $marginR;

        // 1. White-out full-width header band so old running headers / "HJPARAM Publication" / stray lines are cleanly covered.
        //    Keep default bottom edge tight at y1 - 65.0 (~8.25pt below blue divider rule) so body never gets clipped.
        $maskTop = $y1;
        $maskBottom = $y1 - 65.0;
        if ($dynamicMaskBottom !== null && $dynamicMaskBottom >= ($y1 - 140.0) && $dynamicMaskBottom <= ($y1 - 57.5)) {
            $maskBottom = $dynamicMaskBottom;
        }
        $out .= sprintf("1.000 1.000 1.000 rg %.2F %.2F %.2F %.2F re f\n", $x0, $maskBottom, $pageW, $maskTop - $maskBottom);

        $topY = $y1 - 19.0;
        $textLeftX = $xLeft;
        if ($logoInfo && !empty($logoInfo['w']) && !empty($logoInfo['h'])) {
            $logoH = 30.0;
            $logoW = $logoH * ($logoInfo['w'] / $logoInfo['h']);
            $out .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /ImHJP Do Q\n", $logoW, $logoH, $xLeft, $topY - $logoH - 1.0);
            $textLeftX = $xLeft + $logoW + 7.0;
        }

        $journalTitle = $meta['journal_title'] ?? 'HJPARAM International Journal';
        $vol = $meta['volume'] ?? '1';
        $iss = $meta['issue'] ?? '1';
        $month = self::normalizeSingleMonth((string) ($meta['month'] ?? date('F')));
        $year = $meta['year'] ?? date('Y');
        $pagesRange = trim((string) ($meta['pages'] ?? '01–08'));
        $monthYear = trim(($month !== '' && strcasecmp($month, 'Regular') !== 0 ? ($month . ' ') : '') . $year);
        $issn = $meta['issn'] ?? 'XXXX-XXXX';
        $issnText = (stripos($issn, 'online') !== false || stripos($issn, 'applied') !== false)
            ? ('ISSN: ' . $issn)
            : ("ISSN: {$issn} (Online)");
        $volLine = "Vol. {$vol}, Issue {$iss} ({$monthYear}), pp. {$pagesRange}";
        $doiLine = 'DOI: ' . (!empty($meta['doi']) ? $meta['doi'] : '10.XXXXX/hjparam.XXXX');

        // Right-aligned ISSN & Vol lines (never allow a long DOI to squeeze the journal title!)
        $rSize = 7.2;
        $w1 = $this->measureString($issnText, false, $rSize);
        $w2 = $this->measureString($volLine, false, $rSize);
        $rightColW = max($w1, $w2, 138.0);

        $out .= $this->pdfText($xRight - $w1, $topY - 8.0, $issnText, false, $rSize, 0.333, 0.333, 0.333);
        $out .= $this->pdfText($xRight - $w2, $topY - 17.5, $volLine, false, $rSize, 0.333, 0.333, 0.333);

        // Left: Complete Journal Name (auto-sized/wrapped so full name fits cleanly without colliding)
        $leftMaxW = max(180.0, ($xRight - $rightColW - 10.0) - $textLeftX);
        $titleSize = 10.0;
        if ($this->measureString($journalTitle, true, $titleSize) > $leftMaxW) {
            $scaled = ($leftMaxW / $this->measureString($journalTitle, true, $titleSize)) * $titleSize;
            if ($scaled >= 8.5) {
                $titleSize = $scaled;
            }
        }
        $titleLines = $this->wrapText($journalTitle, true, $titleSize, $leftMaxW);
        $titleY = $topY - 11.5;
        if (count($titleLines) > 1) {
            $titleY = $topY - 8.5;
        }
        foreach (array_slice($titleLines, 0, 2) as $tIdx => $tLine) {
            $out .= $this->pdfText($textLeftX, $titleY - ($tIdx * 11.5), $tLine, true, $titleSize, 0.004, 0.267, 0.545);
        }

        // Subtitle: green HJPARAM + gray Intellectual Services & Technology | Open Access | Peer Reviewed
        $subSize = 7.2;
        $subY = $titleY - ((min(2, count($titleLines)) - 1) * 11.5) - 11.0;
        $pGreen = 'HJPARAM';
        $pGray = ' Intellectual Services & Technology | Open Access | Peer Reviewed';
        $gw = $this->measureString($pGreen, true, $subSize);
        $subGrayW = $this->measureString($pGray, false, $subSize);
        $out .= $this->pdfText($textLeftX, $subY, $pGreen, true, $subSize, 0.353, 0.620, 0.227);
        $out .= $this->pdfText($textLeftX + $gw, $subY, $pGray, false, $subSize, 0.333, 0.333, 0.333);

        // DOI placement: right-aligned on line 3 if it fits without touching the subtitle;
        // otherwise placed cleanly on its own right-aligned line right above the blue divider rule.
        $subRightEdge = $textLeftX + $gw + $subGrayW;
        $doiAvailW = ($xRight - $subRightEdge) - 10.0;
        $doiW = $this->measureString($doiLine, false, $rSize);

        if ($doiW <= $doiAvailW) {
            $out .= $this->pdfText($xRight - $doiW, $topY - 27.0, $doiLine, false, $rSize, 0.333, 0.333, 0.333);
            $ruleY = min($topY - 35.0, $subY - 7.5);
        } else {
            // Long DOI: render right-aligned neatly below the subtitle line so zero overlap ever happens
            $doiSize = 6.3;
            $fullHeaderW = $xRight - $textLeftX;
            $rawDoiW = $this->measureString($doiLine, false, $doiSize);
            if ($rawDoiW > $fullHeaderW) {
                $doiSize = max(5.0, ($fullHeaderW / $rawDoiW) * $doiSize);
                $rawDoiW = $this->measureString($doiLine, false, $doiSize);
            }
            $doiY = $subY - 9.0;
            $out .= $this->pdfText($xRight - $rawDoiW, $doiY, $doiLine, false, $doiSize, 0.333, 0.333, 0.333);
            $ruleY = $doiY - 5.5;
        }

        // Clean blue divider rule (Image 1)
        $out .= sprintf("1.50 w 0.106 0.373 0.659 RG %.2F %.2F m %.2F %.2F l S\n", $xLeft, $ruleY, $xRight, $ruleY);

        // 2. White-out full-width footer band (covers legacy Word/LibreOffice teal line + "HJPARAM Publication" text)
        $fMaskTop = $y0 + 46.0;
        $maxFooterMaskTop = $allowDeeperFooterMask ? ($y0 + 135.0) : ($y0 + 70.0);
        if ($dynamicFooterMaskTop !== null && $dynamicFooterMaskTop > $fMaskTop && $dynamicFooterMaskTop <= $maxFooterMaskTop) {
            $fMaskTop = $dynamicFooterMaskTop;
        }
        $out .= sprintf("1.000 1.000 1.000 rg %.2F %.2F %.2F %.2F re f\n", $x0, $y0, $pageW, $fMaskTop - $y0);

        $fy = $y0 + 22.0;
        $fSize = 7.2;
        $out .= sprintf("0.60 w 0.153 0.659 0.643 RG %.2F %.2F m %.2F %.2F l S\n", $xLeft, $fy + 11.5, $xRight, $fy + 11.5);

        $leftUrl = 'https://hjparam.com';
        $out .= $this->pdfText($xLeft, $fy, $leftUrl, false, $fSize, 0.106, 0.373, 0.659);
        $lw = $this->measureString($leftUrl, false, $fSize);
        $out .= sprintf("0.40 w 0.106 0.373 0.659 RG %.2F %.2F m %.2F %.2F l S\n", $xLeft, $fy - 1.5, $xLeft + $lw, $fy - 1.5);

        $publisherName = $meta['publisher_name'] ?? 'HJPARAM Intellectual Services & Technology';
        $centerTxt = "© {$year} The Author(s). Published by {$publisherName} under CC BY 4.0";
        $cw = $this->measureString($centerTxt, false, $fSize);
        $cx = max($xLeft + $lw + 6.0, $x0 + ($pageW - $cw) / 2.0);
        $out .= $this->pdfText($cx, $fy, $centerTxt, false, $fSize, 0.333, 0.333, 0.333);

        [$displayPage, $displayTotal] = $this->resolveDisplayPages($pageNum, $totalPages, $pagesRange);
        $p1 = 'Page ';
        $p2 = (string) $displayPage;
        $p3 = ' of ' . (string) $displayTotal;
        $pw1 = $this->measureString($p1, false, $fSize);
        $pw2 = $this->measureString($p2, true, $fSize);
        $pw3 = $this->measureString($p3, false, $fSize);
        $sx = $xRight - ($pw1 + $pw2 + $pw3);
        $out .= $this->pdfText($sx, $fy, $p1, false, $fSize, 0.333, 0.333, 0.333);
        $out .= $this->pdfText($sx + $pw1, $fy, $p2, true, $fSize, 0.004, 0.267, 0.545);
        $out .= $this->pdfText($sx + $pw1 + $pw2, $fy, $p3, false, $fSize, 0.333, 0.333, 0.333);

        return $out;
    }

    /**
     * Expand /Contents value into an ordered list of stream object references ("N G R"),
     * flattening any indirect array objects (per ISO 32000-1 §7.7.3.3).
     */
    protected function resolveContentStreamRefs(string $rawContents, int $depth = 0): array
    {
        if ($depth > 4 || trim($rawContents) === '') {
            return [];
        }

        $refs = [];
        if (preg_match_all('/(\d+)\s+(\d+)\s+R/', $rawContents, $cm, PREG_SET_ORDER)) {
            foreach ($cm as $m) {
                $id = (int) $m[1];
                $gen = (int) $m[2];
                $body = $this->readRawObjectBody($id);
                if ($body !== null && str_starts_with(ltrim($body), '[')) {
                    foreach ($this->resolveContentStreamRefs($body, $depth + 1) as $subRef) {
                        $refs[] = $subRef;
                    }
                } else {
                    $refs[] = "{$id} {$gen} R";
                }
            }
        }
        return $refs;
    }

    /**
     * Inflate a FlateDecode PDF stream safely (handling zlib wrapper, raw deflate, or trailing bytes).
     */
    protected function inflatePdfStream(string $rawStream): string|false
    {
        if (function_exists('gzuncompress')) {
            $dec = @gzuncompress($rawStream);
            if ($dec !== false) {
                return $dec;
            }
        }
        if (function_exists('gzinflate')) {
            $dec = @gzinflate($rawStream);
            if ($dec !== false) {
                return $dec;
            }
            if (strlen($rawStream) > 2) {
                $dec = @gzinflate(substr($rawStream, 2));
                if ($dec !== false) {
                    return $dec;
                }
            }
        }
        return false;
    }

    /**
     * Analyze a page's content streams in a single pass to compute:
     *  - headerMaskBottom: deeper mask bound if a legacy Word/LibreOffice header extends below y1 - 69.5
     *  - footerMaskTop: deeper mask bound if a legacy Word/LibreOffice footer sits higher than y0 + 46
     *  - minQDepth / endQDepth: exact q/Q graphics-state nesting balance so our overlay always renders in identity user space.
     */
    protected function analyzePageStreams(array $contentRefs, float $x0, float $y0, float $x1, float $y1): array
    {
        $pageW = $x1 - $x0;
        $hZoneTop = $y1 - 58.0;
        $hZoneBot = $y1 - 138.0;
        $fZoneTop = $y0 + 70.0;
        $fZoneBot = $y0 + 30.0;

        $lowestLegacyRuleY = null;
        $lowestLegacyTextY = null;
        $safetyTopY = null;
        $highestBadgeTop = null;
        $highestFooterY = null;
        $candidateHeaderRules = [];
        $ruleWidthByY = [];
        $visualBodyEvents = [];
        $nonLegacyTextBaselines = [];

        $qDepth = 0;
        $minQDepth = 0;

        foreach ($contentRefs as $ref) {
            if (!preg_match('/^(\d+)\s+/', trim($ref), $rm)) {
                continue;
            }
            $objId = (int) $rm[1];
            $body = $this->readRawObjectBody($objId);
            if (!$body) {
                continue;
            }
            $parsed = $this->extractDictAndStream($body);
            if (!$parsed) {
                continue;
            }
            [$dict, $raw] = $parsed;
            $filter = $dict['Filter'] ?? '';
            if (stripos($filter, 'FlateDecode') !== false) {
                $dec = $this->inflatePdfStream($raw);
                if ($dec === false) {
                    continue;
                }
                $raw = $dec;
            }
            if ($raw === '' || strlen($raw) > 2097152) {
                continue;
            }

            // Count exact q/Q balance outside (...) strings and <...> hex strings
            $rawNoStrings = preg_replace('/\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]*>/', ' ', $raw);
            if (preg_match_all('/(?<![\w\/])([qQ])(?![\w])/', (string) $rawNoStrings, $qm)) {
                foreach ($qm[1] as $op) {
                    if ($op === 'q') {
                        $qDepth++;
                    } else {
                        $qDepth--;
                        if ($qDepth < $minQDepth) {
                            $minQDepth = $qDepth;
                        }
                    }
                }
            }

            // Skip expensive line-by-line visual scan if stream is huge (>512KB)
            if (strlen($raw) > 524288) {
                continue;
            }

            // Track vertical affine CTM (sy, ty) and stroke/fill colors (supporting RG/rg, G/g, SCN/scn)
            $stack = [];
            $sy = 1.0;
            $ty = 0.0;
            $sx = 1.0;
            $isAccentStroke = false;
            $isAccentFill = false;
            $isWhiteStroke = false;
            $isWhiteFill = false;
            $tmY = 0.0;
            $lastMoveX = null;
            $lastMoveY = null;

            $lines = preg_split('/\r\n|\r|\n/', $raw);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                // Standalone or leading q / trailing Q on line
                $trimmedNoStr = preg_replace('/\((?:\\\\.|[^\\\\()])*\)/', ' ', $line);
                if (preg_match('/^(?:q\s*)+$/', $line)) {
                    $countQ = substr_count($line, 'q');
                    for ($qi = 0; $qi < $countQ; $qi++) {
                        $stack[] = [$sx, $sy, $ty, $isAccentStroke, $isAccentFill, $isWhiteStroke, $isWhiteFill];
                    }
                    continue;
                }
                if (preg_match('/^(?:Q\s*)+$/', $line)) {
                    $countQ = substr_count($line, 'Q');
                    for ($qi = 0; $qi < $countQ && !empty($stack); $qi++) {
                        [$sx, $sy, $ty, $isAccentStroke, $isAccentFill, $isWhiteStroke, $isWhiteFill] = array_pop($stack);
                    }
                    continue;
                }
                if (preg_match('/^q\b/', (string) $trimmedNoStr)) {
                    $stack[] = [$sx, $sy, $ty, $isAccentStroke, $isAccentFill, $isWhiteStroke, $isWhiteFill];
                }

                // CTM transform (a b c d e f cm)
                if (preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+cm\b/', $line, $cm)) {
                    $a = (float) $cm[1];
                    $d = (float) $cm[4];
                    $f = (float) $cm[6];
                    if (abs($a) > 0.0001 && abs($d) > 0.0001) {
                        $ty = $sy * $f + $ty;
                        $sy = $sy * $d;
                        $sx = $sx * $a;
                    }
                }

                // Stroke / fill color (RGB RG/rg, Gray G/g, ICC SCN/scn/SC/sc)
                if (preg_match('/(\d*\.?\d+)\s+(\d*\.?\d+)\s+(\d*\.?\d+)\s+(?:RG|SCN|SC)\b/', $line, $rgm)) {
                    $r = (float) $rgm[1];
                    $g = (float) $rgm[2];
                    $b = (float) $rgm[3];
                    $isWhiteStroke = ($r >= 0.98 && $g >= 0.98 && $b >= 0.98);
                    $isAccentStroke = (!$isWhiteStroke && (($b >= 0.35 && ($b > ($r + 0.15) || $g >= 0.45)) || ($g >= 0.40 && $g > ($r + 0.12))));
                } elseif (preg_match('/(\d*\.?\d+)\s+G\b/', $line, $gm)) {
                    $isWhiteStroke = ((float) $gm[1] >= 0.98);
                    $isAccentStroke = false;
                }
                if (preg_match('/(\d*\.?\d+)\s+(\d*\.?\d+)\s+(\d*\.?\d+)\s+(?:rg|scn|sc)\b/', $line, $rgm)) {
                    $r = (float) $rgm[1];
                    $g = (float) $rgm[2];
                    $b = (float) $rgm[3];
                    $isWhiteFill = ($r >= 0.98 && $g >= 0.98 && $b >= 0.98);
                    $isAccentFill = (!$isWhiteFill && (($b >= 0.35 && ($b > ($r + 0.15) || $g >= 0.45)) || ($g >= 0.40 && $g > ($r + 0.12))));
                } elseif (preg_match('/(\d*\.?\d+)\s+g\b/', $line, $gm)) {
                    $isWhiteFill = ((float) $gm[1] >= 0.98);
                    $isAccentFill = false;
                }

                // Wide or segmented horizontal divider rule: x1 y1 m x2 y2 l (groups multi-cell table borders by Y)
                if (!$isWhiteStroke && preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+m\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+l\b/', $line, $lm)) {
                    $lx1 = (float) $lm[1];
                    $ly1 = (float) $lm[2];
                    $lx2 = (float) $lm[3];
                    $ly2 = (float) $lm[4];
                    $py1 = $sy * $ly1 + $ty;
                    $py2 = $sy * $ly2 + $ty;
                    $w = abs($sx * ($lx2 - $lx1));
                    if (abs($py1 - $py2) <= 2.5 && $w >= 18.0) {
                        if ($py1 <= $hZoneTop && $py1 >= $hZoneBot) {
                            $yk = sprintf('%.1f', round($py1 * 2) / 2);
                            $ruleWidthByY[$yk] = ($ruleWidthByY[$yk] ?? 0.0) + $w;
                            if ($w >= ($pageW * 0.45) || $ruleWidthByY[$yk] >= ($pageW * 0.45)) {
                                $candidateHeaderRules[] = $py1;
                                if ($isAccentStroke) {
                                    $lowestLegacyRuleY = ($lowestLegacyRuleY === null) ? $py1 : min($lowestLegacyRuleY, $py1);
                                }
                            }
                        } elseif ($py1 >= $fZoneBot && $py1 <= $fZoneTop && $w >= ($pageW * 0.45) && $isAccentStroke) {
                            $highestFooterY = ($highestFooterY === null) ? ($py1 + 2.0) : max($highestFooterY, $py1 + 2.0);
                        }
                    }
                } elseif (preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+m\s*$/', $line, $mm)) {
                    $lastMoveX = (float) $mm[1];
                    $lastMoveY = (float) $mm[2];
                } elseif (!$isWhiteStroke && $lastMoveY !== null && preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+l\b/', $line, $lm2)) {
                    $lx2 = (float) $lm2[1];
                    $ly2 = (float) $lm2[2];
                    $py1 = $sy * $lastMoveY + $ty;
                    $py2 = $sy * $ly2 + $ty;
                    $w = abs($sx * ($lx2 - $lastMoveX));
                    if (abs($py1 - $py2) <= 2.5 && $w >= 18.0) {
                        if ($py1 <= $hZoneTop && $py1 >= $hZoneBot) {
                            $yk = sprintf('%.1f', round($py1 * 2) / 2);
                            $ruleWidthByY[$yk] = ($ruleWidthByY[$yk] ?? 0.0) + $w;
                            if ($w >= ($pageW * 0.45) || $ruleWidthByY[$yk] >= ($pageW * 0.45)) {
                                $candidateHeaderRules[] = $py1;
                                if ($isAccentStroke) {
                                    $lowestLegacyRuleY = ($lowestLegacyRuleY === null) ? $py1 : min($lowestLegacyRuleY, $py1);
                                }
                            }
                        } elseif ($py1 >= $fZoneBot && $py1 <= $fZoneTop && $w >= ($pageW * 0.45) && $isAccentStroke) {
                            $highestFooterY = ($highestFooterY === null) ? ($py1 + 2.0) : max($highestFooterY, $py1 + 2.0);
                        }
                    }
                    $lastMoveY = null;
                }

                // Detect 4-vertex filled rectangle badges (e.g. x1 y1 m x2 y1 l x2 y2 l x1 y2 l h f)
                if (!$isWhiteFill && preg_match('/\bh\s*(?:f|F|f\*|B)/', $line) && preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+m\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+l\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+l/', $line, $pm3)) {
                    $xs = [(float) $pm3[1], (float) $pm3[3], (float) $pm3[5]];
                    $ys = [$sy * (float) $pm3[2] + $ty, $sy * (float) $pm3[4] + $ty, $sy * (float) $pm3[6] + $ty];
                    $pw = abs($sx * (max($xs) - min($xs)));
                    $ph = max($ys) - min($ys);
                    $pTop = max($ys);
                    if ($pw >= 20.0 && $ph >= 6.0 && $ph <= 26.0 && $pTop <= ($y1 - 60.0) && $pTop >= ($y1 - 210.0)) {
                        $highestBadgeTop = ($highestBadgeTop === null) ? $pTop : max($highestBadgeTop, $pTop);
                        $visualBodyEvents[] = ['y' => $pTop, 'baseY' => min($ys) + 2.0, 'isBadge' => true];
                    }
                }

                // Thin horizontal rectangle divider rule OR RESEARCH ARTICLE colored badge (handles single or multi-cell borders)
                if (preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+re\b/', $line, $rem)) {
                    $ry = (float) $rem[2];
                    $rw = abs($sx * (float) $rem[3]);
                    $rh = abs($sy * (float) $rem[4]);
                    $pyBot = ($sy >= 0) ? ($sy * $ry + $ty) : ($sy * ($ry + (float) $rem[4]) + $ty);
                    $pyTop = $pyBot + $rh;
                    if (!$isWhiteFill && $rw >= 18.0 && $rh <= 4.5) {
                        if ($pyBot <= $hZoneTop && $pyBot >= $hZoneBot) {
                            $yk = sprintf('%.1f', round($pyBot * 2) / 2);
                            $ruleWidthByY[$yk] = ($ruleWidthByY[$yk] ?? 0.0) + $rw;
                            if ($rw >= ($pageW * 0.45) || $ruleWidthByY[$yk] >= ($pageW * 0.45)) {
                                $candidateHeaderRules[] = $pyBot;
                                if ($isAccentFill) {
                                    $lowestLegacyRuleY = ($lowestLegacyRuleY === null) ? $pyBot : min($lowestLegacyRuleY, $pyBot);
                                }
                            }
                        } elseif ($pyBot >= $fZoneBot && $pyBot <= $fZoneTop && $rw >= ($pageW * 0.45) && $isAccentFill) {
                            $highestFooterY = ($highestFooterY === null) ? ($pyTop + 2.0) : max($highestFooterY, $pyTop + 2.0);
                        }
                    } elseif (!$isWhiteFill && $rw >= 20.0 && $rh >= 6.0 && $rh <= 26.0 && $pyTop <= ($y1 - 60.0) && $pyTop >= ($y1 - 210.0)) {
                        $highestBadgeTop = ($highestBadgeTop === null) ? $pyTop : max($highestBadgeTop, $pyTop);
                        $visualBodyEvents[] = ['y' => $pyTop, 'baseY' => $pyBot + 2.0, 'isBadge' => true];
                    }
                }

                // Text matrix / positioning
                if (preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+Tm\b/', $line, $tmm)) {
                    $tmY = (float) $tmm[6];
                } elseif (preg_match('/(-?\d*\.?\d+)\s+(-?\d*\.?\d+)\s+(?:Td|TD)\b/', $line, $tdm)) {
                    $tmY += (float) $tdm[2];
                }

                // Check literal (...) or multi-glyph CID hex <...> text strings inside header / footer / top body zones
                $hasTextOp = (strpos($line, 'Tj') !== false || strpos($line, 'TJ') !== false);
                if ($hasTextOp && strpos($line, '(') !== false) {
                    $pageY = $sy * $tmY + $ty;
                    if (preg_match_all('/\(([^()]*)\)/', $line, $sm)) {
                        $txt = strtolower(implode('', $sm[1]));
                        $isLegacyTxt = (
                            strpos($txt, 'hjparam publication') !== false ||
                            strpos($txt, 'open access') !== false ||
                            strpos($txt, 'peer reviewed') !== false ||
                            strpos($txt, 'doi:') !== false ||
                            strpos($txt, '10.xxxxx') !== false ||
                            strpos($txt, 'issn:') !== false ||
                            strpos($txt, 'pp. xx') !== false ||
                            preg_match('/\b(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)\s*[-–—]\s*(jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec)\b/iu', $txt)
                        );
                        if ($pageY <= $hZoneTop && $pageY >= $hZoneBot) {
                            if (strpos($txt, 'research article') !== false || strpos($txt, 'received:') !== false) {
                                $safetyTopY = ($safetyTopY === null) ? ($pageY + 9.0) : max($safetyTopY, $pageY + 9.0);
                                $visualBodyEvents[] = ['y' => $pageY + 9.0, 'baseY' => $pageY, 'isBadge' => false];
                                $nonLegacyTextBaselines[] = $pageY;
                            } elseif ($isLegacyTxt) {
                                $lowestLegacyTextY = ($lowestLegacyTextY === null) ? $pageY : min($lowestLegacyTextY, $pageY);
                            } elseif (trim($txt) !== '') {
                                $visualBodyEvents[] = ['y' => $pageY + 8.5, 'baseY' => $pageY, 'isBadge' => false];
                                $nonLegacyTextBaselines[] = $pageY;
                            }
                        } elseif ($pageY < $hZoneBot && $pageY >= ($y1 - 210.0) && trim($txt) !== '') {
                            if (strpos($txt, 'research article') !== false || strpos($txt, 'received:') !== false) {
                                $safetyTopY = ($safetyTopY === null) ? ($pageY + 9.0) : max($safetyTopY, $pageY + 9.0);
                            }
                            $visualBodyEvents[] = ['y' => $pageY + 8.5, 'baseY' => $pageY, 'isBadge' => false];
                            $nonLegacyTextBaselines[] = $pageY;
                        } elseif ($pageY >= $fZoneBot && $pageY <= $fZoneTop) {
                            if (
                                strpos($txt, 'hjparam') !== false ||
                                strpos($txt, 'cc by') !== false ||
                                strpos($txt, 'published by') !== false ||
                                strpos($txt, 'the author') !== false ||
                                strpos($txt, 'hjparam.com') !== false
                            ) {
                                $highestFooterY = ($highestFooterY === null) ? ($pageY + 12.0) : max($highestFooterY, $pageY + 12.0);
                            }
                        }
                    }
                } elseif ($hasTextOp && strpos($line, '<') !== false) {
                    // Require at least 3 CID hex glyphs (>= 12 hex chars) to ignore empty spacer spaces like <0003>
                    if (preg_match_all('/<([0-9A-Fa-f\s]+)>/', $line, $hm)) {
                        $hexLen = strlen((string) preg_replace('/\s+/', '', implode('', $hm[1])));
                        if ($hexLen >= 12) {
                            $pageY = $sy * $tmY + $ty;
                            if ($pageY <= $hZoneTop && $pageY >= ($y1 - 210.0)) {
                                $visualBodyEvents[] = ['y' => $pageY + 8.5, 'baseY' => $pageY, 'isBadge' => false];
                                $nonLegacyTextBaselines[] = $pageY;
                            }
                        }
                    }
                }

                if (preg_match('/\bQ$/', (string) $trimmedNoStr) && !empty($stack)) {
                    [$sx, $sy, $ty, $isAccentStroke, $isAccentFill, $isWhiteStroke, $isWhiteFill] = array_pop($stack);
                }
            }
        }

        // Prefer pixel-exact colored badge rectangle top over estimated text height when present
        if ($highestBadgeTop !== null) {
            $safetyTopY = $highestBadgeTop;
        }

        // Any wide thin horizontal rule sitting ABOVE RESEARCH ARTICLE (or above the top body line) is a stray old header rule
        $bodyBaselineCeiling = !empty($nonLegacyTextBaselines) ? max($nonLegacyTextBaselines) : null;
        $strayRuleAboveBody = null;
        foreach ($candidateHeaderRules as $ry) {
            if ($safetyTopY !== null && $ry > ($safetyTopY - 1.0)) {
                $strayRuleAboveBody = ($strayRuleAboveBody === null) ? $ry : min($strayRuleAboveBody, $ry);
            } elseif ($safetyTopY === null && $bodyBaselineCeiling !== null && $ry >= ($bodyBaselineCeiling + 1.0)) {
                $strayRuleAboveBody = ($strayRuleAboveBody === null) ? $ry : min($strayRuleAboveBody, $ry);
            }
        }
        if ($strayRuleAboveBody !== null) {
            $lowestLegacyRuleY = ($lowestLegacyRuleY === null) ? $strayRuleAboveBody : min($lowestLegacyRuleY, $strayRuleAboveBody);
        }

        $headerBottom = null;
        if ($lowestLegacyRuleY !== null) {
            $headerBottom = $lowestLegacyRuleY - 2.5;
        } elseif ($lowestLegacyTextY !== null) {
            $headerBottom = $lowestLegacyTextY - 12.0;
        }
        // On Page 1 where RESEARCH ARTICLE is known, wipe the entire header zone cleanly down to 1.5pt above RESEARCH ARTICLE
        if ($safetyTopY !== null) {
            $safeCeiling = $safetyTopY + 1.5;
            $headerBottom = ($headerBottom !== null) ? max(min($headerBottom, $safeCeiling), $safeCeiling) : $safeCeiling;
        }

        $maskBound = $headerBottom !== null ? min($y1 - 65.0, $headerBottom) : ($y1 - 65.0);
        $bodyTopY = ($safetyTopY !== null) ? $safetyTopY : null;
        $page2BodyTop = null;
        if ($bodyTopY === null) {
            foreach ($visualBodyEvents as $ev) {
                if ($ev['y'] <= ($y1 - 57.5) && $ev['y'] >= ($y1 - 150.0)) {
                    $page2BodyTop = ($page2BodyTop === null) ? $ev['y'] : max($page2BodyTop, $ev['y']);
                }
                if ($ev['y'] <= ($maskBound + 1.0) && $ev['y'] >= ($y1 - 210.0)) {
                    $bodyTopY = ($bodyTopY === null) ? $ev['y'] : max($bodyTopY, $ev['y']);
                }
            }
        }

        return [
            'headerMaskBottom' => $headerBottom,
            'footerMaskTop' => $highestFooterY,
            'bodyTopY' => $bodyTopY,
            'page2BodyTop' => $page2BodyTop,
            'hasSafetyTop' => ($safetyTopY !== null),
            'minQDepth' => $minQDepth,
            'endQDepth' => $qDepth,
        ];
    }

    protected function resolveDisplayPages(int $pageNum, int $totalPages, string $pagesRange): array
    {
        if ($pagesRange !== '' && preg_match('/^\s*(\d+)\s*[-–—]\s*(\d+)\s*$/u', $pagesRange, $m)) {
            $sp = (int) $m[1];
            $ep = (int) $m[2];
            if ($sp >= 1 && $ep >= $sp) {
                $displayPage = $sp + $pageNum - 1;
                $displayTotal = ($ep - $sp + 1 === $totalPages) ? $ep : ($sp + $totalPages - 1);
                return [$displayPage, $displayTotal];
            }
        }
        return [$pageNum, $totalPages];
    }

    // =========================================================================
    // LOW-LEVEL PDF PARSER (CLASSIC XREF + PDF 1.5 XREF STREAM + OBJSTM)
    // =========================================================================

    protected function parseXrefChain(): bool
    {
        $tail = strlen($this->pdf) > 65536 ? substr($this->pdf, -65536) : $this->pdf;
        if (!preg_match_all('/startxref\s+(\d+)/', $tail, $m) || empty($m[1])) {
            return false;
        }
        $offset = (int) end($m[1]);
        $this->lastXrefOffset = 0;

        $visited = [];
        $isPrimary = true;

        while ($offset > 0 && !isset($visited[$offset])) {
            $visited[$offset] = true;
            $resolved = $this->resolveXrefOffset($offset);
            if ($resolved === null) {
                return false;
            }
            $offset = $resolved;
            if ($isPrimary) {
                $this->lastXrefOffset = $offset;
            }

            $slice = substr($this->pdf, $offset, 64);
            if (preg_match('/^\s*xref\b/', (string) $slice)) {
                $prev = $this->parseClassicXrefAt($offset, $isPrimary);
            } else {
                if ($isPrimary) {
                    $this->usesXrefStream = true;
                }
                $prev = $this->parseXrefStreamAt($offset, $isPrimary);
            }

            if ($prev === false) {
                return false;
            }
            $isPrimary = false;
            $offset = (int) $prev;
        }

        return !empty($this->xref) && !empty($this->trailer['Root']);
    }

    /**
     * Tolerate minor byte shifts around xref / obj offsets in generator-repaired PDFs.
     */
    protected function resolveXrefOffset(int $offset): ?int
    {
        $len = strlen($this->pdf);
        if ($offset < 0 || $offset >= $len) {
            return null;
        }
        $slice = substr($this->pdf, $offset, 64);
        if (preg_match('/^\s*(?:xref\b|\d+\s+\d+\s+obj\b)/', (string) $slice)) {
            return $offset;
        }
        $searchStart = max(0, $offset - 16);
        $window = substr($this->pdf, $searchStart, 128);
        if (preg_match('/(?:^|[\r\n])\s*(?:xref\b|\d+\s+\d+\s+obj\b)/', (string) $window, $m, PREG_OFFSET_CAPTURE)) {
            $rel = $m[0][1];
            $matched = $m[0][0];
            $trimSkip = strlen($matched) - strlen(ltrim($matched));
            return $searchStart + $rel + $trimSkip;
        }
        return null;
    }

    /**
     * Whole-file fallback object scanner when a PDF's xref/startxref table is malformed or truncated.
     */
    protected function scanObjectsFallback(): bool
    {
        $this->xref = [];
        $this->trailer = [];
        $this->usesXrefStream = false;

        if (!preg_match_all('/(?:^|[\r\n])\s*(\d+)\s+\d+\s+obj\b/m', $this->pdf, $matches, PREG_OFFSET_CAPTURE)) {
            return false;
        }

        $maxId = 0;
        foreach ($matches[1] as $idx => $idCap) {
            $objId = (int) $idCap[0];
            $objOff = $matches[0][$idx][1];
            // Advance past leading \r/\n to actual digits
            while ($objOff < strlen($this->pdf) && ($this->pdf[$objOff] === "\r" || $this->pdf[$objOff] === "\n")) {
                $objOff++;
            }
            $this->xref[$objId] = ['type' => 1, 'offset' => $objOff];
            if ($objId > $maxId) {
                $maxId = $objId;
            }
        }

        // Also unpack any /ObjStm streams discovered in the scan
        $stmIds = [];
        foreach ($this->xref as $id => $entry) {
            $body = $this->readRawObjectBody($id);
            if ($body && preg_match('/\/Type\s*\/ObjStm\b/', $body)) {
                $stmIds[] = $id;
            } elseif ($body && preg_match('/\/Type\s*\/Catalog\b/', $body) && empty($this->trailer['Root'])) {
                $this->trailer['Root'] = "{$id} 0 R";
            }
        }
        foreach ($stmIds as $stmId) {
            $idxCounter = 0;
            foreach ($this->decodeObjStm($stmId) as $subId => $subBody) {
                if (!isset($this->xref[$subId])) {
                    $this->xref[$subId] = ['type' => 2, 'stmId' => $stmId, 'index' => $idxCounter];
                }
                if (preg_match('/\/Type\s*\/Catalog\b/', $subBody) && empty($this->trailer['Root'])) {
                    $this->trailer['Root'] = "{$subId} 0 R";
                }
                $idxCounter++;
            }
        }

        if (empty($this->trailer['Root'])) {
            $tail = strlen($this->pdf) > 65536 ? substr($this->pdf, -65536) : $this->pdf;
            if (preg_match('/\/Root\s+(\d+\s+\d+\s+R)/', $tail, $rm)) {
                $this->trailer['Root'] = $rm[1];
            }
        }

        return !empty($this->xref) && !empty($this->trailer['Root']);
    }

    protected function parseClassicXrefAt(int $offset, bool $isPrimary): int|false
    {
        $chunk = substr($this->pdf, $offset);
        if (!preg_match('/^\s*xref\b([\s\S]*?)\btrailer\b/i', $chunk, $m, PREG_OFFSET_CAPTURE)) {
            return false;
        }

        $tableBody = trim($m[1][0]);
        $trailerOffsetInChunk = $m[0][1] + strlen($m[0][0]);
        $restAfterTrailer = substr($chunk, $trailerOffsetInChunk);
        $dictPos = strpos($restAfterTrailer, '<<');
        if ($dictPos === false) {
            return false;
        }
        $tIdx = $dictPos;
        $trailerStr = $this->readPdfValue($restAfterTrailer, $tIdx, strlen($restAfterTrailer));
        $trailerDict = $this->parseFlatDict($trailerStr);
        if ($isPrimary) {
            $this->trailer = $trailerDict;
        } else {
            $this->trailer += $trailerDict;
        }

        $lines = preg_split('/\r\n|\r|\n/', $tableBody);
        $i = 0;
        $totalLines = count($lines);
        while ($i < $totalLines) {
            $line = trim($lines[$i]);
            $i++;
            if ($line === '') continue;
            if (preg_match('/^(\d+)\s+(\d+)$/', $line, $hm)) {
                $startId = (int) $hm[1];
                $count = (int) $hm[2];
                for ($k = 0; $k < $count && $i < $totalLines; $k++, $i++) {
                    $entryLine = trim($lines[$i]);
                    if (preg_match('/^(\d+)\s+(\d+)\s+([nf])/', $entryLine, $em)) {
                        $objId = $startId + $k;
                        if (!isset($this->xref[$objId]) && $em[3] === 'n') {
                            $this->xref[$objId] = ['type' => 1, 'offset' => (int) $em[1]];
                        }
                    }
                }
            }
        }

        // Hybrid-reference PDF (ISO 32000-1 §7.5.8.4): classic xref trailer referencing compressed /XRefStm
        if (!empty($trailerDict['XRefStm']) && is_numeric($trailerDict['XRefStm'])) {
            $stmOff = $this->resolveXrefOffset((int) $trailerDict['XRefStm']);
            if ($stmOff !== null) {
                $this->parseXrefStreamAt($stmOff, false);
            }
        }

        return isset($trailerDict['Prev']) ? (int) $trailerDict['Prev'] : 0;
    }

    protected function parseXrefStreamAt(int $offset, bool $isPrimary): int|false
    {
        $chunk = substr($this->pdf, $offset, 1048576);
        if (!preg_match('/^\s*\d+\s+\d+\s+obj\b([\s\S]*?)endobj/', $chunk, $m)) {
            return false;
        }
        $body = $m[1];
        $extracted = $this->extractDictAndStream($body);
        if (!$extracted) {
            return false;
        }
        [$dict, $rawStream] = $extracted;

        if ($isPrimary) {
            $this->trailer = $dict;
        } else {
            $this->trailer += $dict;
        }

        $stream = $rawStream;
        if (isset($dict['Filter']) && str_contains($dict['Filter'], 'FlateDecode')) {
            $decoded = $this->inflatePdfStream($rawStream);
            if ($decoded === false) {
                return false;
            }
            $stream = $decoded;
        }

        // Parse /W [w1 w2 w3]
        if (empty($dict['W']) || !preg_match_all('/\d+/', $dict['W'], $wm) || count($wm[0]) < 3) {
            return false;
        }
        $w1 = (int) $wm[0][0];
        $w2 = (int) $wm[0][1];
        $w3 = (int) $wm[0][2];
        $rowBytes = $w1 + $w2 + $w3;
        if ($rowBytes <= 0) {
            return false;
        }

        // Handle PNG / TIFF Predictor if present in /DecodeParms
        if (!empty($dict['DecodeParms']) && preg_match('/\/Predictor\s+(\d+)/', $dict['DecodeParms'], $pm)) {
            $predictor = (int) $pm[1];
            $cols = $rowBytes;
            if (preg_match('/\/Columns\s+(\d+)/', $dict['DecodeParms'], $cm)) {
                $cols = max(1, (int) $cm[1]);
            }
            if ($predictor >= 10) {
                $stream = $this->unfilterPngRows($stream, $cols);
            } elseif ($predictor === 2) {
                $stream = $this->unfilterTiffRows($stream, $cols);
            }
        }

        $size = (int) ($dict['Size'] ?? 0);
        $indexPairs = [0, $size];
        if (!empty($dict['Index']) && preg_match_all('/\d+/', $dict['Index'], $im) && count($im[0]) >= 2) {
            $indexPairs = array_map('intval', $im[0]);
        }

        $pos = 0;
        $totalLen = strlen($stream);
        for ($p = 0; $p + 1 < count($indexPairs); $p += 2) {
            $startId = $indexPairs[$p];
            $count = $indexPairs[$p + 1];
            for ($k = 0; $k < $count; $k++) {
                if ($pos + $rowBytes > $totalLen) {
                    break;
                }
                $type = $w1 > 0 ? $this->unpackUInt(substr($stream, $pos, $w1)) : 1;
                $f2 = $w2 > 0 ? $this->unpackUInt(substr($stream, $pos + $w1, $w2)) : 0;
                $f3 = $w3 > 0 ? $this->unpackUInt(substr($stream, $pos + $w1 + $w2, $w3)) : 0;
                $pos += $rowBytes;

                $objId = $startId + $k;
                if (!isset($this->xref[$objId])) {
                    if ($type === 1) {
                        $this->xref[$objId] = ['type' => 1, 'offset' => $f2];
                    } elseif ($type === 2) {
                        $this->xref[$objId] = ['type' => 2, 'stmId' => $f2, 'index' => $f3];
                    }
                }
            }
        }

        return isset($dict['Prev']) ? (int) $dict['Prev'] : 0;
    }

    protected function unpackUInt(string $bytes): int
    {
        $val = 0;
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $val = ($val << 8) | ord($bytes[$i]);
        }
        return $val;
    }

    protected function unfilterPngRows(string $data, int $cols): string
    {
        $stride = $cols + 1;
        $len = strlen($data);
        $out = '';
        $prevRow = array_fill(0, $cols, 0);

        for ($offset = 0; $offset + $stride <= $len; $offset += $stride) {
            $filter = ord($data[$offset]);
            $row = [];
            for ($i = 0; $i < $cols; $i++) {
                $raw = ord($data[$offset + 1 + $i]);
                $left = $i > 0 ? $row[$i - 1] : 0;
                $up = $prevRow[$i];
                $upLeft = $i > 0 ? $prevRow[$i - 1] : 0;

                $val = match ($filter) {
                    0 => $raw,
                    1 => ($raw + $left) & 0xFF,
                    2 => ($raw + $up) & 0xFF,
                    3 => ($raw + (($left + $up) >> 1)) & 0xFF,
                    4 => ($raw + $this->paeth($left, $up, $upLeft)) & 0xFF,
                    default => $raw,
                };
                $row[$i] = $val;
                $out .= chr($val);
            }
            $prevRow = $row;
        }
        return $out;
    }

    protected function unfilterTiffRows(string $data, int $cols): string
    {
        if ($cols <= 0) {
            return $data;
        }
        $len = strlen($data);
        $out = '';
        for ($offset = 0; $offset + $cols <= $len; $offset += $cols) {
            $prev = 0;
            for ($i = 0; $i < $cols; $i++) {
                $val = (ord($data[$offset + $i]) + $prev) & 0xFF;
                $out .= chr($val);
                $prev = $val;
            }
        }
        return $out;
    }

    protected function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);
        if ($pa <= $pb && $pa <= $pc) return $a;
        if ($pb <= $pc) return $b;
        return $c;
    }

    protected function readRawObjectBody(int $objId): ?string
    {
        $entry = $this->xref[$objId] ?? null;
        if (!$entry) {
            return null;
        }

        if ($entry['type'] === 1) {
            $exact = substr($this->pdf, (int) $entry['offset'], 2097152);
            if (preg_match('/^\s*' . $objId . '\s+\d+\s+obj\b([\s\S]*?)endobj/', (string) $exact, $m)) {
                return trim($m[1]);
            }
            $startOff = max(0, (int) $entry['offset'] - 16);
            $chunk = substr($this->pdf, $startOff, 2097152);
            if (preg_match('/(?:^|[\s])' . $objId . '\s+\d+\s+obj\b([\s\S]*?)endobj/', (string) $chunk, $m)) {
                return trim($m[1]);
            }
            return null;
        }

        if ($entry['type'] === 2) {
            $stmId = $entry['stmId'];
            if (!isset($this->objStmCache[$stmId])) {
                $this->objStmCache[$stmId] = $this->decodeObjStm($stmId);
            }
            return $this->objStmCache[$stmId][$objId] ?? null;
        }

        return null;
    }

    protected function extractDictAndStream(string $body, int $depth = 0): ?array
    {
        $pos = strpos($body, '<<');
        if ($pos === false) return null;
        $len = strlen($body);
        $i = $pos;
        $dictRaw = $this->readPdfValue($body, $i, $len);
        $dict = $this->parseFlatDict($dictRaw);

        $rest = substr($body, $i);
        if (!preg_match('/^\s*stream(?:\r\n|\n|\r)([\s\S]*)/', $rest, $sm)) {
            return null;
        }
        $streamArea = $sm[1];
        if (!empty($dict['Length'])) {
            $lenVal = trim($dict['Length']);
            if (is_numeric($lenVal)) {
                $slen = (int) $lenVal;
                if ($slen >= 0 && $slen <= strlen($streamArea)) {
                    return [$dict, substr($streamArea, 0, $slen)];
                }
            } elseif ($depth === 0 && preg_match('/^(\d+)\s+\d+\s+R$/', $lenVal, $lm)) {
                $lenBody = $this->readRawObjectBody((int) $lm[1]);
                if ($lenBody !== null && is_numeric(trim($lenBody))) {
                    $slen = (int) trim($lenBody);
                    if ($slen >= 0 && $slen <= strlen($streamArea)) {
                        return [$dict, substr($streamArea, 0, $slen)];
                    }
                }
            }
        }
        if (preg_match('/^([\s\S]*?)(?:\r?\n)?endstream/', $streamArea, $em)) {
            return [$dict, $em[1]];
        }
        return null;
    }

    protected function decodeObjStm(int $stmId): array
    {
        $body = $this->readRawObjectBody($stmId);
        if (!$body) return [];
        $extracted = $this->extractDictAndStream($body);
        if (!$extracted) {
            return [];
        }
        [$dict, $rawStream] = $extracted;
        $data = $rawStream;
        if (isset($dict['Filter']) && str_contains($dict['Filter'], 'FlateDecode')) {
            $decoded = $this->inflatePdfStream($rawStream);
            if ($decoded === false) {
                return [];
            }
            $data = $decoded;
        }

        $n = (int) ($dict['N'] ?? 0);
        $first = (int) ($dict['First'] ?? 0);
        $header = substr($data, 0, $first);
        $payload = substr($data, $first);
        if (!preg_match_all('/\d+/', $header, $nums) || count($nums[0]) < $n * 2) {
            return [];
        }

        $pairs = [];
        for ($i = 0; $i < $n; $i++) {
            $pairs[] = [(int) $nums[0][$i * 2], (int) $nums[0][$i * 2 + 1]];
        }
        usort($pairs, fn($a, $b) => $a[1] <=> $b[1]);

        $map = [];
        $payloadLen = strlen($payload);
        for ($i = 0; $i < count($pairs); $i++) {
            [$id, $off] = $pairs[$i];
            $nextOff = ($i + 1 < count($pairs)) ? $pairs[$i + 1][1] : $payloadLen;
            if ($off >= 0 && $nextOff >= $off && $off <= $payloadLen) {
                $map[$id] = trim(substr($payload, $off, $nextOff - $off));
            }
        }
        return $map;
    }

    protected function readObjectDict(int $objId): ?array
    {
        $body = $this->readRawObjectBody($objId);
        if (!$body) return null;
        return $this->parseFlatDict($body);
    }

    protected function collectPages(int $nodeId, array $inherited, array &$pages): void
    {
        $dict = $this->readObjectDict($nodeId);
        if (!$dict) return;

        $merged = $inherited;
        foreach (['MediaBox', 'CropBox', 'Rotate', 'Resources'] as $k) {
            if (isset($dict[$k])) {
                $merged[$k] = $dict[$k];
            }
        }

        $type = trim((string) ($dict['Type'] ?? ''));
        if ($type === '/Pages' || isset($dict['Kids'])) {
            if (!empty($dict['Kids']) && preg_match_all('/(\d+)\s+\d+\s+R/', $dict['Kids'], $km)) {
                foreach ($km[1] as $kidId) {
                    $this->collectPages((int) $kidId, $merged, $pages);
                }
            }
            return;
        }

        if ($type === '/Page' || isset($dict['Contents'])) {
            $pages[] = [
                'id' => $nodeId,
                'MediaBox' => $this->parseBox($merged['MediaBox'] ?? ''),
                'CropBox' => $this->parseBox($merged['CropBox'] ?? ''),
                'Rotate' => isset($merged['Rotate']) ? (int) trim($merged['Rotate']) : 0,
                'ContentsRaw' => $dict['Contents'] ?? '',
                'ResourcesRaw' => $merged['Resources'] ?? '<< >>',
            ];
        }
    }

    protected function parseBox(string $str): ?array
    {
        $str = trim($str);
        if (preg_match('/^(\d+)\s+\d+\s+R$/', $str, $rm)) {
            $resolved = $this->readRawObjectBody((int) $rm[1]);
            if ($resolved !== null) {
                $str = $resolved;
            }
        }
        if (preg_match('/\[\s*([\d.\-]+)\s+([\d.\-]+)\s+([\d.\-]+)\s+([\d.\-]+)\s*\]/', $str, $m)) {
            return [(float) $m[1], (float) $m[2], (float) $m[3], (float) $m[4]];
        }
        return null;
    }

    /**
     * Parse top-level entries of a PDF dictionary (handling nested << >>, [ ], ( ) cleanly).
     */
    protected function parseFlatDict(string $raw): array
    {
        $start = strpos($raw, '<<');
        if ($start === false) return [];
        $len = strlen($raw);
        $i = $start + 2;
        $entries = [];

        while ($i < $len) {
            $this->skipPdfWs($raw, $i, $len);
            if ($i + 1 < $len && $raw[$i] === '>' && $raw[$i + 1] === '>') {
                break;
            }
            if ($raw[$i] !== '/') {
                $i++;
                continue;
            }
            $i++;
            $keyStart = $i;
            while ($i < $len && !ctype_space($raw[$i]) && !in_array($raw[$i], ['/', '<', '>', '[', ']', '(', ')'], true)) {
                $i++;
            }
            $key = substr($raw, $keyStart, $i - $keyStart);
            $this->skipPdfWs($raw, $i, $len);
            $val = $this->readPdfValue($raw, $i, $len);
            if ($key !== '') {
                $entries[$key] = trim($val);
            }
        }

        return $entries;
    }

    protected function skipPdfWs(string $s, int &$i, int $len): void
    {
        while ($i < $len) {
            if (ctype_space($s[$i])) {
                $i++;
            } elseif ($s[$i] === '%') {
                while ($i < $len && $s[$i] !== "\n" && $s[$i] !== "\r") $i++;
            } else {
                break;
            }
        }
    }

    protected function readPdfValue(string $s, int &$i, int $len): string
    {
        if ($i >= $len) return '';
        $start = $i;
        $ch = $s[$i];

        if ($ch === '<' && $i + 1 < $len && $s[$i + 1] === '<') {
            $depth = 0;
            while ($i < $len) {
                if ($i + 1 < $len && $s[$i] === '<' && $s[$i + 1] === '<') { $depth++; $i += 2; }
                elseif ($i + 1 < $len && $s[$i] === '>' && $s[$i + 1] === '>') { $depth--; $i += 2; if ($depth <= 0) break; }
                elseif ($s[$i] === '(') { $this->readPdfValue($s, $i, $len); }
                else { $i++; }
            }
            return substr($s, $start, $i - $start);
        }

        if ($ch === '[') {
            $depth = 0;
            while ($i < $len) {
                if ($s[$i] === '[') $depth++;
                elseif ($s[$i] === ']') { $depth--; $i++; if ($depth <= 0) break; else continue; }
                elseif ($s[$i] === '(') { $this->readPdfValue($s, $i, $len); continue; }
                $i++;
            }
            return substr($s, $start, $i - $start);
        }

        if ($ch === '(') {
            $depth = 0;
            while ($i < $len) {
                if ($s[$i] === '\\') { $i += 2; continue; }
                if ($s[$i] === '(') $depth++;
                elseif ($s[$i] === ')') { $depth--; $i++; if ($depth <= 0) break; else continue; }
                $i++;
            }
            return substr($s, $start, $i - $start);
        }

        if ($ch === '<') {
            $i++;
            while ($i < $len && $s[$i] !== '>') $i++;
            if ($i < $len) $i++;
            return substr($s, $start, $i - $start);
        }

        if ($ch === '/') {
            $i++;
            while ($i < $len && !ctype_space($s[$i]) && !in_array($s[$i], ['<', '>', '[', ']', '(', ')', '/'], true)) {
                $i++;
            }
            return substr($s, $start, $i - $start);
        }

        // Token (could be "N 0 R")
        while ($i < $len && !ctype_space($s[$i]) && !in_array($s[$i], ['<', '>', '[', ']', '(', ')', '/'], true)) {
            $i++;
        }
        $firstTok = substr($s, $start, $i - $start);

        if (ctype_digit($firstTok)) {
            $save = $i;
            $this->skipPdfWs($s, $i, $len);
            $gStart = $i;
            while ($i < $len && ctype_digit($s[$i])) $i++;
            $gTok = substr($s, $gStart, $i - $gStart);
            $this->skipPdfWs($s, $i, $len);
            if ($gTok !== '' && $i < $len && $s[$i] === 'R' && ($i + 1 >= $len || ctype_space($s[$i + 1]) || in_array($s[$i + 1], ['/', '>', ']', '<'], true))) {
                $i++;
                return substr($s, $start, $i - $start);
            }
            $i = $save;
        }

        return $firstTok;
    }

    /**
     * Replace or insert a key inside the raw << ... >> dict string of an object.
     */
    protected function replaceDictEntry(string $rawObj, string $key, string $newValue): string
    {
        $entries = $this->parseFlatDict($rawObj);
        $entries[$key] = $newValue;

        $dictStr = "<<\n";
        foreach ($entries as $k => $v) {
            $dictStr .= "  /{$k} {$v}\n";
        }
        $dictStr .= ">>";
        return $dictStr;
    }

    /**
     * Merge our overlay /Font (/FHJP1, /FHJP2) and /XObject (/ImHJP) entries into an existing /Resources dict.
     */
    protected function mergeOverlayResources(string $rawRes, int $f1Id, int $f2Id, ?int $logoId): string
    {
        $entries = $this->parseFlatDict($rawRes);

        // Merge /Font
        $fontVal = $entries['Font'] ?? '<< >>';
        if (preg_match('/^\s*(\d+)\s+\d+\s+R\s*$/', $fontVal, $fm)) {
            $fontBody = $this->readRawObjectBody((int) $fm[1]);
            $fontVal = $fontBody ?: '<< >>';
        }
        $fontEntries = $this->parseFlatDict($fontVal);
        $fontEntries['FHJP1'] = "{$f1Id} 0 R";
        $fontEntries['FHJP2'] = "{$f2Id} 0 R";
        $newFont = '<<';
        foreach ($fontEntries as $fk => $fv) {
            $newFont .= " /{$fk} {$fv}";
        }
        $newFont .= ' >>';
        $entries['Font'] = $newFont;

        // Merge /XObject if logo is embedded
        if ($logoId !== null) {
            $xObjVal = $entries['XObject'] ?? '<< >>';
            if (preg_match('/^\s*(\d+)\s+\d+\s+R\s*$/', $xObjVal, $xm)) {
                $xBody = $this->readRawObjectBody((int) $xm[1]);
                $xObjVal = $xBody ?: '<< >>';
            }
            $xEntries = $this->parseFlatDict($xObjVal);
            $xEntries['ImHJP'] = "{$logoId} 0 R";
            $newX = '<<';
            foreach ($xEntries as $xk => $xv) {
                $newX .= " /{$xk} {$xv}";
            }
            $newX .= ' >>';
            $entries['XObject'] = $newX;
        }

        $out = "<<\n";
        foreach ($entries as $k => $v) {
            $out .= "  /{$k} {$v}\n";
        }
        $out .= ">>";
        return $out;
    }

    /**
     * Append all modified and newly created objects as a spec-compliant incremental update.
     */
    protected function appendIncrementalUpdate(array $newObjects, int $nextId): string
    {
        $out = $this->pdf;
        if (!str_ends_with($out, "\n")) {
            $out .= "\n";
        }

        ksort($newObjects);
        $offsets = [];
        foreach ($newObjects as $objId => $body) {
            $offsets[$objId] = strlen($out);
            $out .= "{$objId} 0 obj\n{$body}\nendobj\n";
        }

        $rootRef = $this->trailer['Root'];
        $prevClause = ($this->lastXrefOffset > 0 && !$this->usedFallbackScan)
            ? (" /Prev {$this->lastXrefOffset}")
            : '';

        if (!$this->usesXrefStream && !$this->usedFallbackScan) {
            $xrefPos = strlen($out);
            $out .= "xref\n";
            foreach ($this->groupContiguousIds(array_keys($offsets)) as [$start, $count]) {
                $out .= "{$start} {$count}\n";
                for ($id = $start; $id < $start + $count; $id++) {
                    $out .= sprintf("%010d 00000 n \n", $offsets[$id]);
                }
            }
            $out .= "trailer\n<< /Size {$nextId} /Root {$rootRef}{$prevClause} >>\n";
            $out .= "startxref\n{$xrefPos}\n%%EOF\n";
            return $out;
        }

        // Write PDF 1.5+ /Type /XRef stream incremental update
        // If fallback scanner rebuilt the whole xref without a valid previous table, include all existing objects cleanly
        $type2Entries = [];
        if ($this->usedFallbackScan) {
            foreach ($this->xref as $existingId => $entry) {
                if (isset($offsets[$existingId])) {
                    continue;
                }
                if ($entry['type'] === 1) {
                    $offsets[$existingId] = $entry['offset'];
                } elseif ($entry['type'] === 2) {
                    $type2Entries[$existingId] = $entry;
                }
            }
        }
        $xrefObjId = $nextId++;
        $xrefPos = strlen($out);
        $offsets[$xrefObjId] = $xrefPos;

        $allIds = array_unique(array_merge(array_keys($offsets), array_keys($type2Entries)));
        $indexArr = [];
        $bin = '';
        foreach ($this->groupContiguousIds($allIds) as [$start, $count]) {
            $indexArr[] = $start;
            $indexArr[] = $count;
            for ($id = $start; $id < $start + $count; $id++) {
                if (isset($offsets[$id])) {
                    $bin .= pack('CNn', 1, $offsets[$id], 0);
                } else {
                    $t2 = $type2Entries[$id];
                    $bin .= pack('CNn', 2, $t2['stmId'], $t2['index']);
                }
            }
        }

        $indexStr = implode(' ', $indexArr);
        $xrefDict = "<< /Type /XRef /Size {$nextId} /Root {$rootRef}{$prevClause} /Index [{$indexStr}] /W [1 4 2] /Length " . strlen($bin) . " >>";
        $out .= "{$xrefObjId} 0 obj\n{$xrefDict}\nstream\n{$bin}\nendstream\nendobj\n";
        $out .= "startxref\n{$xrefPos}\n%%EOF\n";

        return $out;
    }

    protected function groupContiguousIds(array $ids): array
    {
        sort($ids);
        $groups = [];
        $start = null;
        $prev = null;
        foreach ($ids as $id) {
            if ($start === null) {
                $start = $id;
                $prev = $id;
            } elseif ($id === $prev + 1) {
                $prev = $id;
            } else {
                $groups[] = [$start, $prev - $start + 1];
                $start = $id;
                $prev = $id;
            }
        }
        if ($start !== null) {
            $groups[] = [$start, $prev - $start + 1];
        }
        return $groups;
    }

    // =========================================================================
    // TEXT / FONT / LOGO HELPERS
    // =========================================================================

    protected function loadLogoJpeg(): ?array
    {
        try {
            $candidates = [
                public_path('images/logo-hd.png'),
                base_path('public/images/logo-hd.png'),
                public_path('images/favicon.png'),
                base_path('public/images/favicon.png'),
                public_path('images/logo.png'),
                base_path('public/images/logo.png'),
            ];
            $logoPath = null;
            foreach ($candidates as $lp) {
                if ($lp && file_exists($lp) && is_readable($lp)) {
                    $logoPath = $lp;
                    break;
                }
            }
            if ($logoPath && function_exists('imagecreatefromstring')) {
                $raw = @file_get_contents($logoPath);
                $im = $raw ? @imagecreatefromstring($raw) : false;
                if ($im) {
                    $w = imagesx($im);
                    $h = imagesy($im);
                    $canvas = imagecreatetruecolor($w, $h);
                    imagealphablending($canvas, true);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefilledrectangle($canvas, 0, 0, $w, $h, $white);
                    imagecopyresampled($canvas, $im, 0, 0, 0, 0, $w, $h, $w, $h);
                    imagedestroy($im);
                    ob_start();
                    imagejpeg($canvas, null, 94);
                    $jpgBytes = ob_get_clean();
                    imagedestroy($canvas);
                    if ($jpgBytes && str_starts_with($jpgBytes, "\xFF\xD8\xFF")) {
                        return ['w' => $w, 'h' => $h, 'data' => $jpgBytes];
                    }
                }
            }
        } catch (\Throwable $e) {}
        return null;
    }

    protected function pdfText(float $x, float $y, string $text, bool $bold, float $size, float $r, float $g, float $b): string
    {
        $font = $bold ? 'FHJP2' : 'FHJP1';
        $clean = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        if ($clean === false) {
            $clean = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }
        $clean = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $clean);
        return sprintf("BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n", $font, $size, $r, $g, $b, $x, $y, $clean);
    }

    protected function measureString(string $text, bool $bold, float $size): float
    {
        static $helv = [
            ' '=>278,'!'=>278,'"'=>355,'#'=>556,'$'=>556,'%'=>889,'&'=>667,'\''=>191,'('=>333,')'=>333,'*'=>389,'+'=>584,','=>278,'-'=>333,'.'=>278,'/'=>278,
            '0'=>556,'1'=>556,'2'=>556,'3'=>556,'4'=>556,'5'=>556,'6'=>556,'7'=>556,'8'=>556,'9'=>556,':'=>278,';'=>278,'<'=>584,'='=>584,'>'=>584,'?'=>556,'@'=>1015,
            'A'=>667,'B'=>667,'C'=>722,'D'=>722,'E'=>667,'F'=>611,'G'=>778,'H'=>722,'I'=>278,'J'=>500,'K'=>667,'L'=>556,'M'=>833,'N'=>722,'O'=>778,'P'=>667,'Q'=>778,'R'=>722,'S'=>667,'T'=>611,'U'=>722,'V'=>667,'W'=>944,'X'=>667,'Y'=>667,'Z'=>611,
            '['=>278,'\\'=>278,']'=>278,'^'=>469,'_'=>556,'`'=>333,
            'a'=>556,'b'=>556,'c'=>500,'d'=>556,'e'=>556,'f'=>278,'g'=>556,'h'=>556,'i'=>222,'j'=>222,'k'=>500,'l'=>222,'m'=>833,'n'=>556,'o'=>556,'p'=>556,'q'=>556,'r'=>333,'s'=>500,'t'=>278,'u'=>556,'v'=>500,'w'=>722,'x'=>500,'y'=>500,'z'=>500,
            '{'=>334,'|'=>260,'}'=>334,'~'=>584,
        ];
        static $helvBold = [
            ' '=>278,'!'=>333,'"'=>474,'#'=>556,'$'=>556,'%'=>889,'&'=>722,'\''=>238,'('=>333,')'=>333,'*'=>389,'+'=>584,','=>278,'-'=>333,'.'=>278,'/'=>278,
            '0'=>556,'1'=>556,'2'=>556,'3'=>556,'4'=>556,'5'=>556,'6'=>556,'7'=>556,'8'=>556,'9'=>556,':'=>333,';'=>333,'<'=>584,'='=>584,'>'=>584,'?'=>611,'@'=>975,
            'A'=>722,'B'=>722,'C'=>722,'D'=>722,'E'=>667,'F'=>611,'G'=>778,'H'=>722,'I'=>278,'J'=>556,'K'=>722,'L'=>611,'M'=>833,'N'=>722,'O'=>778,'P'=>667,'Q'=>778,'R'=>722,'S'=>667,'T'=>611,'U'=>722,'V'=>667,'W'=>944,'X'=>667,'Y'=>667,'Z'=>611,
            '['=>333,'\\'=>278,']'=>333,'^'=>584,'_'=>556,'`'=>333,
            'a'=>556,'b'=>611,'c'=>556,'d'=>611,'e'=>556,'f'=>333,'g'=>611,'h'=>611,'i'=>278,'j'=>278,'k'=>556,'l'=>278,'m'=>889,'n'=>611,'o'=>611,'p'=>611,'q'=>611,'r'=>389,'s'=>556,'t'=>333,'u'=>611,'v'=>556,'w'=>778,'x'=>556,'y'=>556,'z'=>500,
            '{'=>389,'|'=>280,'}'=>389,'~'=>584,
        ];

        $clean = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        if ($clean === false) {
            $clean = $text;
        }
        $tbl = $bold ? $helvBold : $helv;
        $units = 0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            $units += $tbl[$ch] ?? 556;
        }
        return ($units / 1000.0) * $size;
    }

    protected function wrapText(string $text, bool $bold, float $size, float $maxW): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($words)) return [''];
        $lines = [];
        $cur = '';
        foreach ($words as $w) {
            $cand = $cur === '' ? $w : ($cur . ' ' . $w);
            if ($this->measureString($cand, $bold, $size) <= $maxW || $cur === '') {
                $cur = $cand;
            } else {
                $lines[] = $cur;
                $cur = $w;
            }
        }
        if ($cur !== '') $lines[] = $cur;
        return $lines;
    }
}
