<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Возвращаем посты с пользователями с пагинацией
        return Post::with('user')->paginate(10);
        
        // Или можно вернуть в формате JSON:
        // return response()->json([
        //     'data' => Post::with('user')->paginate(10)
        // ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Валидация данных
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'user_id' => 'required|exists:users,id'
        ]);

        // Создание поста
        $post = Post::create($validated);

        // Возвращаем созданный пост с пользователем
        return response()->json([
            'message' => 'Post created successfully',
            'data' => $post->load('user')
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Post $post)
    {
        // Возвращаем конкретный пост с пользователем
        return $post->load('user');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Post $post)
    {
        // Валидация данных
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'user_id' => 'sometimes|exists:users,id'
        ]);

        // Обновление поста
        $post->update($validated);

        // Возвращаем обновленный пост
        return response()->json([
            'message' => 'Post updated successfully',
            'data' => $post->load('user')
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Post $post)
    {
        // Удаление поста
        $post->delete();

        return response()->json([
            'message' => 'Post deleted successfully'
        ]);
    }
}