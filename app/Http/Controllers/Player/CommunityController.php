<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Services\Player\Community;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Every change answers with the new list of posts. */
class CommunityController extends Controller
{
    public function __construct(private Community $community) {}

    public function index(Request $request): JsonResponse
    {
        return $this->list($request);
    }

    public function post(Request $request): JsonResponse
    {
        return $this->list($request, $this->community->post($request->user(), $request->json('text')));
    }

    public function edit(Request $request): JsonResponse
    {
        $this->community->edit($request->user(), $request->json('id'), $request->json('text'));

        return $this->list($request);
    }

    public function comment(Request $request): JsonResponse
    {
        $this->community->comment($request->user(), $request->json('post'), $request->json('text'));

        return $this->list($request);
    }

    public function like(Request $request): JsonResponse
    {
        return $this->list($request, $this->community->like($request->user(), $request->json('post'), $request->json('on') === true));
    }

    public function deletePost(Request $request): JsonResponse
    {
        return $this->list($request, $this->community->delete($request->user(), CommunityPost::class, $request->json('id')));
    }

    public function deleteComment(Request $request): JsonResponse
    {
        return $this->list($request, $this->community->delete($request->user(), CommunityComment::class, $request->json('id')));
    }

    private function list(Request $request, array $more = []): JsonResponse
    {
        return $this->ok($more + ['posts' => $this->community->posts($request->user())]);
    }
}
