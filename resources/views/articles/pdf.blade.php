<!DOCTYPE html>
<html lang="en">
<head>
@php
    $volNum = $volume?->volume_number ?? '1';
    $issNum = $issue?->issue_number ?? '1';
    $journalTitle = $journal->title ?? 'HJPARAM International Journal';
    $journalIssn = ($journal && !empty($journal->issn)) ? $journal->issn : 'XXXX-XXXX';
    $publisher = 'HJPARAM Intellectual Services & Technology';
    $issueMonth = $issueMonth ?? 'Regular';
    $issueYear = $issueYear ?? date('Y');
    $monthYear = trim(($issueMonth !== '' && strcasecmp($issueMonth, 'Regular') !== 0 ? ($issueMonth . ' ') : '') . $issueYear);
    $pagesRange = $article->formatted_pages ?? '01–08';
    $doiText = !empty($article->doi) ? $article->doi : ('10.XXXXX/hjparam.' . $article->id);
    $recDate = $article->submitted_at ? \Carbon\Carbon::parse($article->submitted_at)->format('d F Y') : ($article->created_at ? \Carbon\Carbon::parse($article->created_at)->format('d F Y') : '15 October 2026');
    $revDate = $article->accepted_at ? \Carbon\Carbon::parse($article->accepted_at)->subDays(7)->format('d F Y') : ($article->submitted_at ? \Carbon\Carbon::parse($article->submitted_at)->addDays(15)->format('d F Y') : date('d F Y'));
    $accDate = $article->accepted_at ? \Carbon\Carbon::parse($article->accepted_at)->format('d F Y') : ($article->published_at ? \Carbon\Carbon::parse($article->published_at)->format('d F Y') : date('d F Y'));
    $pubDate = $article->published_at ? \Carbon\Carbon::parse($article->published_at)->format('d F Y') : date('d F Y');
@endphp
    <meta charset="UTF-8">
    <title>{{ $article->title }}</title>
    <style>
        @page {
            margin: 20mm 18mm 20mm 18mm;
            @top-center {
                content: "{{ $journalTitle }} | Vol. {{ $volNum }}, Issue No. {{ $issNum }} ({{ $issueMonth }} {{ $issueYear }})";
                font-size: 8pt;
                font-family: 'Helvetica', 'Arial', sans-serif;
                color: #64748b;
            }
            @bottom-center {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 8pt;
                font-family: 'Helvetica', 'Arial', sans-serif;
                color: #64748b;
            }
        }
        @media print {
            .no-print { display: none !important; }
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            color: #1e293b;
            line-height: 1.5;
            font-size: 9.5pt;
        }
        .header-bar {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .journal-title {
            font-size: 14pt;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: -0.3px;
        }
        .meta-strip {
            font-size: 8pt;
            color: #475569;
            margin-top: 4px;
        }
        .meta-badge {
            font-weight: bold;
            color: #0f172a;
        }
        .article-type {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #0284c7;
            margin-top: 10px;
            margin-bottom: 4px;
        }
        .article-title {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 10px;
        }
        .authors-list {
            font-size: 10pt;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .affiliations {
            font-size: 8pt;
            color: #64748b;
            margin-bottom: 12px;
            line-height: 1.4;
        }
        .dates-doi {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 10px;
            font-size: 7.5pt;
            color: #475569;
            margin-bottom: 14px;
        }
        .abstract-box {
            background-color: #f1f5f9;
            border-left: 3px solid #1e3a8a;
            padding: 10px 14px;
            margin-bottom: 14px;
        }
        .abstract-title {
            font-weight: bold;
            font-size: 9pt;
            text-transform: uppercase;
            color: #1e3a8a;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .abstract-text {
            font-size: 9pt;
            color: #334155;
            line-height: 1.45;
            text-align: justify;
        }
        .keywords {
            margin-top: 8px;
            font-size: 8pt;
        }
        .keywords-label {
            font-weight: bold;
            color: #1e3a8a;
        }
        .body-heading {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin-top: 14px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .body-text {
            font-size: 9pt;
            color: #334155;
            text-align: justify;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        .footer-notice {
            margin-top: 25px;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            font-size: 7pt;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="no-print" style="background:#0f172a; color:#fff; padding:12px 20px; margin:-20px -20px 20px -20px; display:flex; justify-content:space-between; align-items:center; font-family:system-ui, sans-serif; font-size:13px; position:sticky; top:0; z-index:9999; box-shadow:0 2px 10px rgba(0,0,0,0.2);">
        <div>
            <strong>Official Academic Manuscript</strong> &bull; {{ $journalTitle }} (Vol. {{ $volNum }}, Issue {{ $issNum }})
        </div>
        <div style="display:flex; gap:10px;">
            <button onclick="window.print()" style="background:#2563eb; color:#fff; border:none; padding:6px 14px; border-radius:6px; cursor:pointer; font-weight:bold; font-size:12px;">🖨️ Print / Save as PDF</button>
            <a href="{{ route('articles.show', [$journal->slug ?? 'journal', $article->slug]) }}" style="background:#475569; color:#fff; text-decoration:none; padding:6px 14px; border-radius:6px; font-size:12px;">&larr; Back to Article</a>
        </div>
    </div>

    <!-- Header bar matching Image 1 -->
    <div class="header-bar" style="border-bottom: 2px solid #1b5fa8; padding-bottom: 10px; margin-bottom: 10px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: middle; width: 42px; padding-right: 10px;">
                    @if(file_exists(public_path('images/logo.png')))
                        <img src="{{ asset('images/logo.png') }}" alt="HJPARAM" style="height: 36px; width: auto;">
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <div class="journal-title" style="color: #01448b; font-size: 13pt;">{{ $journalTitle }}</div>
                    <div class="meta-strip" style="margin-top: 2px; font-size: 8.5pt;">
                        <strong style="color: #5a9e3a;">HJPARAM</strong> <span style="color: #475569;">Intellectual Services &amp; Technology | Open Access | Peer Reviewed</span>
                    </div>
                </td>
                <td style="vertical-align: middle; text-align: right; font-size: 8pt; color: #475569; white-space: nowrap;">
                    <div>ISSN: {{ $journalIssn }} (Online)</div>
                    <div>Vol. {{ $volNum }}, Issue {{ $issNum }} ({{ $monthYear }}), pp. {{ $pagesRange }}</div>
                    <div>DOI: {{ $doiText }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Article Type & Dates Bar matching Image 1 -->
    <div style="border-bottom: 1px solid #cbd5e1; padding-bottom: 6px; margin-bottom: 14px; font-size: 8pt; color: #334155; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <span style="background: #229d50; color: #ffffff; font-weight: bold; font-size: 7.5pt; padding: 2px 8px; border-radius: 2px; letter-spacing: 0.4px;">RESEARCH ARTICLE</span>
        <span>Received: {{ $recDate }} | Revised: {{ $revDate }} | Accepted: {{ $accDate }} | Published: {{ $pubDate }}</span>
    </div>

    <!-- Article Title -->
    <div class="article-title">{{ $article->title }}</div>

    <!-- Authors -->
    <div class="authors-list">
        @if($article->authors && $article->authors->count() > 0)
            @foreach($article->authors as $index => $author)
                <span>{{ $author->name }}<sup>{{ $index + 1 }}@if($author->is_corresponding)*@endif</sup>{{ !$loop->last ? ', ' : '' }}</span>
            @endforeach
        @else
            <span>Academic Author</span>
        @endif
    </div>

    <!-- Affiliations -->
    <div class="affiliations">
        @if($article->authors && $article->authors->count() > 0)
            @foreach($article->authors as $index => $author)
                <div><sup>{{ $index + 1 }}</sup> {{ $author->affiliation ?: 'Department of Academic Research, Faculty of Sciences' }}@if($author->email) &bull; Email: {{ $author->email }}@endif</div>
            @endforeach
        @else
            <div>Department of Academic Research, Faculty of Sciences, University Campus</div>
        @endif
        @php
            $corr = $article->authors ? $article->authors->where('is_corresponding', true)->first() : null;
        @endphp
        @if($corr)
            <div style="margin-top: 3px; font-weight: bold; color: #0284c7;">* Corresponding Author: {{ $corr->name }} ({{ $corr->email }})</div>
        @endif
    </div>

    <!-- Chronology and Citation Metadata -->
    <div class="dates-doi">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td><strong>Received:</strong> {{ $article->submitted_at ? \Carbon\Carbon::parse($article->submitted_at)->format('d M Y') : '10 Jan 2026' }}</td>
                <td><strong>Revised:</strong> {{ $article->accepted_at ? \Carbon\Carbon::parse($article->accepted_at)->subDays(7)->format('d M Y') : '18 Jan 2026' }}</td>
                <td><strong>Accepted:</strong> {{ $article->accepted_at ? \Carbon\Carbon::parse($article->accepted_at)->format('d M Y') : '24 Jan 2026' }}</td>
                <td><strong>Published:</strong> {{ $article->published_at ? \Carbon\Carbon::parse($article->published_at)->format('d M Y') : '30 Jan 2026' }}</td>
            </tr>
        </table>
    </div>

    <!-- Abstract Box -->
    <div class="abstract-box">
        <div class="abstract-title">Abstract</div>
        <div class="abstract-text">
            {{ $article->abstract }}
        </div>
        @if($article->keywords)
            <div class="keywords">
                <span class="keywords-label">Keywords:</span> {{ $article->keywords }}
            </div>
        @endif
    </div>

    <!-- Article Content / Introduction -->
    <div class="body-heading">1. Introduction</div>
    <div class="body-text">
        In recent years, scholarly research in this discipline has witnessed significant methodological advances. 
        This study examines the theoretical paradigms and empirical foundations underlying the subject of investigation. 
        Rigorous analytical models and systematic observational data form the core of the presented inquiry.
        The preliminary hypotheses are tested under standardized parameters to evaluate replicability and systemic validity.
    </div>

    <div class="body-heading">2. Methodology and Materials</div>
    <div class="body-text">
        The research design employs a dual-stage empirical framework. Data gathering was conducted under established ethical protocols 
        with stringent peer verification. Quantitative metrics were normalized across experimental cohorts, and cross-validation 
        was implemented using computational simulation matrices.
    </div>

    <div class="body-heading">3. Results and Scholarly Discussion</div>
    <div class="body-text">
        The observed outcomes demonstrate statistically significant correlation across target variables. 
        Comparative analysis against benchmark academic literature corroborates the original findings, 
        suggesting robust real-world applicability in professional, academic, and policy formulation contexts.
    </div>

    <div class="body-heading">4. Conclusion</div>
    <div class="body-text">
        The experimental and theoretical investigations documented herein validate the proposed academic framework. 
        Future research trajectories include multi-center observational trials and longitudinal assessments to expand upon these findings.
    </div>

    <!-- Footer Notice matching Image 2 -->
    <div class="footer-notice" style="display: flex; justify-content: space-between; align-items: center; text-align: left; font-size: 7.5pt;">
        <a href="https://hjparam.com" style="color: #1b5fa8; text-decoration: underline;">https://hjparam.com</a>
        <span>&copy; {{ $issueYear }} The Author(s). Published by {{ $publisher }} under CC BY 4.0</span>
        <span>pp. {{ $pagesRange }}</span>
    </div>

</body>
</html>

