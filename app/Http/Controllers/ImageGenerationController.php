<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeneratePromptRequest;
use App\Http\Resources\ImageGenerationResource;
use App\Models\ImageGeneration;
use App\Services\OpenAIService;
use Illuminate\Http\Request;

class ImageGenerationController extends Controller
{
    public function __construct(private OpenAIService $openAIService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $generations = $user->imageGenerations()
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return ImageGenerationResource::collection($generations)->response();
    }

    public function generatePrompt(GeneratePromptRequest $request)
    {
        try {
            $user = $request->user();
            $image = $request->file('image');

            $originalName = $image->getClientOriginalName();
            $sanitizedName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));

            $extension = $image->getClientOriginalExtension();
            $safeFilename = $sanitizedName . '_' . time() . '.' . $extension;

            $imagePath = $image->storeAs('uploads/images', $safeFilename, 'public');

            $generatedPrompt = $this->openAIService->generatePromptFromImage($image);

            $imageGeneration = ImageGeneration::create([
                'user_id' => $user->id,
                'image_path' => $imagePath,
                'generated_prompt' => $generatedPrompt,
                'original_filename' => $originalName,
                'file_size' => $image->getSize(),
                'mime_type' => $image->getMimeType()
            ]);

            return response()->json(new ImageGenerationResource($imageGeneration), 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to Generate Prompt from Image',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
