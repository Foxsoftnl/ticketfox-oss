<?php

namespace App\Http\Controllers;

use App\Services\FeedbackService;
use App\Support\LoginBranding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Openbare feedbackpagina (link uit de feedbackmail, zonder inloggen). */
class FeedbackController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $t = FeedbackService::ticketFor($token);
        $settings = FeedbackService::settings();
        $branding = LoginBranding::shared();

        return Inertia::render('feedback', [
            'branding' => ['name' => $branding['name'], 'logo_url' => $branding['portal_logo_url'] ?? $branding['logo_url']],
            'state' => ! $t ? 'invalid' : ($t->feedback_at ? 'done' : (FeedbackService::expired($t) ? 'expired' : 'open')),
            'ticket' => $t ? ['number' => $t->number, 'subject' => $t->subject, 'completed_at' => $t->completed_at?->format('d-m-Y')] : null,
            'given' => $t?->feedback_at ? ['rating' => $t->feedback_rating, 'comment' => $t->feedback_comment, 'at' => $t->feedback_at->format('d-m-Y H:i')] : null,
            'stars' => min(5, max(0, $request->integer('sterren'))) ?: null,
            'commentRequiredMax' => $settings['comment_required_max'],
            'token' => $token,
        ]);
    }

    public function store(Request $request, string $token, FeedbackService $feedback): RedirectResponse
    {
        $t = FeedbackService::ticketFor($token);
        abort_unless($t && ! FeedbackService::expired($t), 404);
        if ($t->feedback_at) {
            return redirect('/feedback/'.$token);
        }
        $max = FeedbackService::settings()['comment_required_max'];
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => [(int) $request->input('rating') <= $max ? 'required' : 'nullable', 'string', 'max:5000'],
        ], ['comment.required' => __('Briefly tell us what could be better.'), 'rating.required' => __('Choose the number of stars.')]);
        $feedback->submit($t, (int) $data['rating'], $data['comment'] ?? null);

        return redirect('/feedback/'.$token);
    }
}
