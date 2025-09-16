<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookReviewController extends Controller
{
    // GET resumen y reseñas recientes
    public function summary(string $workId)
    {
        $avg = BookReview::where('work_id', $workId)->avg('rating');
        $count = BookReview::where('work_id', $workId)->count();

        $recent = BookReview::with('user:id,name')
            ->where('work_id', $workId)
            ->latest()
            ->limit(5)
            ->get(['id','user_id','rating','comment','created_at']);

        $userReview = null;
        if (Auth::check()) {
            $userReview = BookReview::where('work_id', $workId)
                ->where('user_id', Auth::id())
                ->first(['id','rating','comment']);
        }

        return response()->json([
            'average' => $avg ? round((float) $avg, 2) : null,
            'count' => $count,
            'userReview' => $userReview,
            'recent' => $recent,
        ]);
    }

    // POST crear/actualizar reseña del usuario autenticado
    public function upsert(string $workId, Request $request)
    {
        $this->middleware('auth');

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = BookReview::updateOrCreate(
            [
                'work_id' => $workId,
                'user_id' => $request->user()->id,
            ],
            [
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]
        );

        // Recalcular resumen mínimo para respuesta rápida
        $avg = BookReview::where('work_id', $workId)->avg('rating');
        $count = BookReview::where('work_id', $workId)->count();

        return response()->json([
            'ok' => true,
            'review' => $review->only(['id','rating','comment']),
            'average' => $avg ? round((float) $avg, 2) : null,
            'count' => $count,
        ]);
    }
}
