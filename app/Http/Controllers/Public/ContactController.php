<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AccountDeletionRequest;
use App\Models\ContactMessage;
use App\Models\User;

class ContactController extends Controller
{
    public function index()
    {
        return view('contact');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        ContactMessage::create($validated);

        return back()->with('success', 'Your inquiry has been logged in our secure system. Our response team will neutralize any bottlenecks in our communication soon.');
    }

    public function storeDeletionRequest(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'reason' => 'nullable|string|max:2000',
            'confirm_deletion' => 'accepted',
        ]);

        AccountDeletionRequest::ensureTableExists();
        $matchedUser = User::where('email', $validated['email'])->first();

        AccountDeletionRequest::create([
            'user_id' => $matchedUser?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => '[Account Deletion Request] ' . $validated['email'],
            'message' => "Account deletion requested via /delete-account.\n\nRegistered Email: {$validated['email']}\nReason/Notes: " . ($validated['reason'] ?: 'Not provided'),
        ]);

        return back()->with('success', 'Your account deletion request has been logged. Our Data Protection Office will verify your identity via email and complete the deletion within 7 business days.');
    }
}
