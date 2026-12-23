<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Blocks;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(?string $slug = null): View
    {
        $categories = PostCategory::whereHas('posts', fn ($q) => $q->published())->withCount(['posts' => fn ($q) => $q->published()])->get();
        $current = $slug ? $categories->firstWhere('slug', $slug) ?? abort(404) : null;
        $posts = Post::published()->with(['cover', 'category'])->when($current, fn ($q) => $q->where('post_category_id', $current->id))
            ->latest('published_at')->latest('id')->paginate(9, pageName: 'sayfa');
        abort_if($posts->currentPage() > 1 && $posts->isEmpty(), 404);

        $total = $current ? Post::published()->count() : $posts->total();

        return view('site.blog', compact('posts', 'categories', 'current', 'total'));
    }

    public function show(Request $request, string $slug): View
    {
        $draft = $request->query('signature') && $request->hasValidSignature();
        $post = Post::query()->when(! $draft, fn ($q) => $q->published())->where('slug', $slug)->with(['cover', 'category', 'approvedComments'])->firstOrFail();
        // Sıradaki: bu yazıdan bir önce yayınlanan; en eskisinde başa dönülür. Yanındakiler önce aynı kategoriden gelir
        $list = fn () => Post::published()->whereKeyNot($post->id)->with(['cover', 'category']);
        $date = $post->published_at ?? now();
        $next = $list()->where(fn ($q) => $q->where('published_at', '<', $date)->orWhere(fn ($q) => $q->where('published_at', $date)->where('id', '<', $post->id)))->latest('published_at')->latest('id')->first()
            ?? $list()->latest('published_at')->latest('id')->first();
        $others = $next ? $list()->whereKeyNot($next->id)->orderByRaw('post_category_id <=> ? desc', [$post->post_category_id])->latest('published_at')->limit(2)->get() : collect();
        [$blocks, $toc] = Blocks::article(Blocks::present($post->body));

        return view('site.yazi', compact('post', 'blocks', 'toc', 'next', 'others') + ['draft' => $draft && ! $post->isLive()]);
    }
}
