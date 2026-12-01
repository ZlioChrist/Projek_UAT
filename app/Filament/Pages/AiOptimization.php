<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\AiPromptPreview;
use App\Models\GeminiChatConversation;
use App\Services\CloudflareMarketingAssistant;
use App\Support\AiMarketingPrompts;
use App\Support\AuthenticatedUser;
use Filament\Pages\Page;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

class AiOptimization extends Page
{
    use WithFileUploads;

    public array $chatMessages = [];

    public ?int $activeConversationId = null;

    public string $chatDraft = '';

    public string $selectedVibe = 'wooden';

    public $uploadedPhoto = null;

    public ?string $chatError = null;

    public ?string $imageError = null;

    public $previewPhoto = null;

    public ?string $previewError = null;

    public ?string $previewErrorForKey = null;

    public bool $isChatThinking = false;

    public bool $isImageThinking = false;

    protected static ?string $title = 'Automatisasi AI';

    protected static ?string $navigationLabel = 'Automatisasi AI';

    protected static ?string $navigationGroup = 'Fitur Tambahan';

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.ai-optimization';

    public function mount(): void
    {
        $latestConversation = GeminiChatConversation::query()
            ->where('user_id', AuthenticatedUser::id())
            ->latest('updated_at')
            ->first();

        if ($latestConversation !== null) {
            $this->openConversation($latestConversation->id);
        }
    }

    protected function getViewData(): array
    {
        $previews = AiPromptPreview::query()
            ->where('user_id', AuthenticatedUser::id())
            ->get()
            ->keyBy('prompt_key');
        $prompts = array_map(function (array $prompt) use ($previews): array {
            $promptKey = Str::slug($prompt['title']);
            $preview = $previews->get($promptKey);

            return [
                ...$prompt,
                'key' => $promptKey,
                'image_url' => $preview === null
                    ? $prompt['image_url']
                    : route('admin.ai-prompt-previews.show', $promptKey),
                'has_custom_image' => $preview !== null,
            ];
        }, app(AiMarketingPrompts::class)->all());

        return [
            'prompts' => $prompts,
            'quickTools' => app(AiMarketingPrompts::class)->quickTools(),
            'conversations' => GeminiChatConversation::query()
                ->where('user_id', AuthenticatedUser::id())
                ->latest('updated_at')
                ->get(),
        ];
    }

    public function savePromptPreview(string $promptKey): bool
    {
        abort_unless(static::canAccess(), 403);
        $this->previewError = null;
        $this->previewErrorForKey = $promptKey;

        abort_unless($this->isValidPromptKey($promptKey), 404);

        $this->validate([
            'previewPhoto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $userId = AuthenticatedUser::id();
        $existingPreview = AiPromptPreview::query()
            ->where('user_id', $userId)
            ->where('prompt_key', $promptKey)
            ->first();
        $mimeType = $this->previewPhoto->getMimeType();
        $newPath = $this->previewPhoto->store('ai-prompt-previews/'.$userId, 'local');

        if (! is_string($newPath)) {
            $this->previewError = 'Foto pratinjau tidak dapat disimpan.';

            return false;
        }

        try {
            DB::transaction(function () use ($userId, $promptKey, $newPath, $mimeType): void {
                AiPromptPreview::query()->updateOrCreate(
                    ['user_id' => $userId, 'prompt_key' => $promptKey],
                    ['image_path' => $newPath, 'image_mime_type' => $mimeType],
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            report($exception);
            $this->previewError = 'Foto pratinjau gagal disimpan. Coba lagi.';

            return false;
        }

        if ($existingPreview !== null
            && $existingPreview->image_path !== $newPath
            && Storage::disk('local')->exists($existingPreview->image_path)
            && ! Storage::disk('local')->delete($existingPreview->image_path)) {
            report(new RuntimeException('An old AI prompt preview could not be deleted.'));
            $this->previewError = 'Foto baru sudah disimpan, tetapi foto lama tidak dapat dihapus.';
        }

        $this->previewPhoto = null;

        return true;
    }

    public function resetPromptPreview(string $promptKey): bool
    {
        abort_unless(static::canAccess(), 403);
        $this->previewError = null;
        $this->previewErrorForKey = $promptKey;

        abort_unless($this->isValidPromptKey($promptKey), 404);

        $preview = AiPromptPreview::query()
            ->where('user_id', AuthenticatedUser::id())
            ->where('prompt_key', $promptKey)
            ->first();

        if ($preview === null) {
            return true;
        }

        $preview->delete();
        if (Storage::disk('local')->exists($preview->image_path)
            && ! Storage::disk('local')->delete($preview->image_path)) {
            report(new RuntimeException('An AI prompt preview could not be deleted.'));
            $this->previewError = 'Gambar bawaan dipulihkan, tetapi foto lama tidak dapat dihapus.';

            return false;
        }

        return true;
    }

    private function isValidPromptKey(string $promptKey): bool
    {
        foreach (app(AiMarketingPrompts::class)->all() as $prompt) {
            if (Str::slug($prompt['title']) === $promptKey) {
                return true;
            }
        }

        return false;
    }

    public function sendChatMessage(CloudflareMarketingAssistant $assistant): void
    {
        abort_unless(static::canAccess(), 403);

        $this->chatError = null;
        $this->imageError = null;
        $message = trim($this->chatDraft);

        if ($message === '' && $this->uploadedPhoto === null) {
            $this->chatError = 'Tulis pesan atau lampirkan foto terlebih dahulu.';

            return;
        }
        if (mb_strlen($message) > 4000) {
            $this->chatError = 'Pesan maksimal 4.000 karakter.';

            return;
        }

        $this->validate([
            'uploadedPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($this->uploadedPhoto !== null) {
            $this->editUploadedPhoto($assistant, $message);

            return;
        }

        if (! $this->allowAiRequest()) {
            $this->chatError = 'Batas penggunaan tercapai. Coba lagi dalam satu menit.';

            return;
        }

        $this->isChatThinking = true;

        $conversation = $this->currentConversation();
        $messages = $conversation === null
            ? []
            : $conversation->messages()
                ->latest('id')
                ->limit(10)
                ->get()
                ->reverse()
                ->map(fn ($item): array => ['role' => $item->role, 'text' => mb_substr($item->content, 0, 4000)])
                ->values()
                ->all();

        if ($message !== '') {
            $messages[] = ['role' => 'user', 'text' => $message];
        }

        $image = null;
        if ($conversation !== null) {
            $lastImageMessage = $conversation->messages()
                ->whereNotNull('image_path')
                ->latest('id')
                ->first();
            if ($lastImageMessage !== null && Storage::disk('local')->exists($lastImageMessage->image_path)) {
                $imageContents = Storage::disk('local')->get($lastImageMessage->image_path);
                $image = [
                    'mime_type' => $lastImageMessage->image_mime_type,
                    'data' => base64_encode($imageContents),
                ];
            }
        }

        try {
            $answer = $assistant->chat($messages, $image);
        } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
            $this->chatError = $this->aiErrorMessage($exception);

            return;
        } finally {
            $this->isChatThinking = false;
        }

        try {
            $this->persistTurn(
                $message,
                $answer,
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->chatError = 'Jawaban AI sudah diterima, tetapi percakapan belum dapat disimpan. Coba kirim pesan lagi.';

            return;
        }
        $this->chatDraft = '';
        $this->uploadedPhoto = null;
        $this->chatError = null;
    }

    public function generateImage(string $prompt, CloudflareMarketingAssistant $assistant): void
    {
        abort_unless(static::canAccess(), 403);

        $this->imageError = null;
        $prompt = trim($prompt);

        if ($prompt === '' || mb_strlen($prompt) > 2048) {
            $this->imageError = 'Prompt kosong atau melebihi batas 2.048 karakter.';

            return;
        }
        if (! $this->allowAiRequest()) {
            $this->imageError = 'Batas penggunaan tercapai. Coba lagi dalam satu menit.';

            return;
        }

        $this->generateAndPersistImage(
            $prompt,
            $prompt,
            'Gambar berhasil dibuat dari prompt ini.',
            $assistant,
        );
    }

    public function generateImageFromBrief(CloudflareMarketingAssistant $assistant): void
    {
        abort_unless(static::canAccess(), 403);

        $this->chatError = null;
        $this->imageError = null;
        $brief = trim($this->chatDraft);

        if ($brief === '') {
            $this->imageError = 'Tulis instruksi gambar terlebih dahulu.';

            return;
        }
        if (mb_strlen($brief) > 4000) {
            $this->imageError = 'Instruksi maksimal 4.000 karakter.';

            return;
        }
        if ($this->uploadedPhoto !== null) {
            $this->imageError = 'Untuk mengedit foto yang dilampirkan, gunakan tombol Kirim.';

            return;
        }
        if (! $this->allowAiRequest()) {
            $this->imageError = 'Batas penggunaan tercapai. Coba lagi dalam satu menit.';

            return;
        }

        $this->isImageThinking = true;
        try {
            $imagePrompt = $assistant->createImagePrompt($brief);
        } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
            $this->imageError = $this->aiErrorMessage($exception);

            return;
        } finally {
            $this->isImageThinking = false;
        }

        if (mb_strlen($imagePrompt) > 2048) {
            $this->imageError = 'Prompt visual yang disusun AI melebihi batas 2.048 karakter. Coba ringkas instruksi Anda.';

            return;
        }

        $this->generateAndPersistImage(
            $brief,
            $imagePrompt,
            "Prompt gambar yang digunakan:\n".$imagePrompt,
            $assistant,
        );
    }

    private function generateAndPersistImage(
        string $userPrompt,
        string $imagePrompt,
        string $answer,
        CloudflareMarketingAssistant $assistant,
    ): void {
        $this->isImageThinking = true;

        try {
            $image = $assistant->generateImage($imagePrompt);
        } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
            $this->imageError = $this->aiErrorMessage($exception);

            return;
        } finally {
            $this->isImageThinking = false;
        }

        $imageData = substr($image['data_uri'], strpos($image['data_uri'], ',') + 1);
        $imageContents = base64_decode($imageData, true);
        if ($imageContents === false) {
            $this->imageError = 'Gambar hasil AI tidak dapat dibaca.';

            return;
        }

        try {
            $this->persistTurn($userPrompt, $answer, null, [
                'contents' => $imageContents,
                'mime_type' => $image['mime_type'],
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $this->imageError = 'Gambar AI sudah dibuat, tetapi belum dapat disimpan ke riwayat percakapan.';

            return;
        }

        $this->chatDraft = '';
        $this->imageError = null;
    }

    public function generateMarketingContent(CloudflareMarketingAssistant $assistant): void
    {
        abort_unless(static::canAccess(), 403);

        $this->chatError = null;
        $prompt = trim($this->chatDraft);

        if ($prompt === '' && $this->uploadedPhoto === null) {
            $this->chatError = 'Tulis prompt atau lampirkan foto terlebih dahulu.';

            return;
        }
        if (mb_strlen($prompt) > 4000) {
            $this->chatError = 'Prompt maksimal 4.000 karakter.';

            return;
        }

        $this->validate([
            'uploadedPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $vibe = match ($this->selectedVibe) {
            'wooden' => 'hangat, alami, dan beraksen kayu',
            'industrial' => 'industrial dengan beton, metal gelap, dan pencahayaan hangat',
            'minimalis' => 'minimalis, cerah, dan lapang',
            'neon' => 'suasana malam modern dengan aksen amber dan neon lembut',
            default => null,
        };
        if ($vibe === null) {
            $this->chatError = 'Gaya visual tidak dikenali. Pilih salah satu gaya yang tersedia.';

            return;
        }
        if (! $this->allowAiRequest()) {
            $this->chatError = 'Batas penggunaan tercapai. Coba lagi dalam satu menit.';

            return;
        }

        if ($prompt === '') {
            $prompt = 'Analisis foto ini dan berikan ide konten yang sesuai untuk usaha kopi saya.';
        }

        $image = null;
        $imageContents = null;
        $imageMimeType = null;
        if ($this->uploadedPhoto !== null) {
            $imageContents = file_get_contents($this->uploadedPhoto->getRealPath());
            if ($imageContents === false) {
                $this->chatError = 'Foto tidak dapat dibaca. Coba pilih file lain.';

                return;
            }

            $imageMimeType = $this->uploadedPhoto->getMimeType();
            $image = [
                'mime_type' => $imageMimeType,
                'data' => base64_encode($imageContents),
            ];
        }

        $this->isChatThinking = true;

        try {
            $answer = $assistant->chat([
                ['role' => 'user', 'text' => $prompt."\n\nGaya visual: ".$vibe],
            ], $image);
        } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
            $this->chatError = $this->aiErrorMessage($exception);

            return;
        } finally {
            $this->isChatThinking = false;
        }

        try {
            $this->persistTurn(
                $prompt,
                $answer,
                $imageContents === null || $imageMimeType === null ? null : [
                    'contents' => $imageContents,
                    'mime_type' => $imageMimeType,
                ],
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->chatError = 'Jawaban AI sudah diterima, tetapi percakapan belum dapat disimpan. Coba lagi.';

            return;
        }

        $this->chatDraft = '';
        $this->uploadedPhoto = null;
        $this->chatError = null;
    }

    public function clearChat(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->activeConversationId = null;
        $this->chatMessages = [];
        $this->chatDraft = '';
        $this->chatError = null;
        $this->imageError = null;
        $this->uploadedPhoto = null;
        $this->isChatThinking = false;
        $this->isImageThinking = false;
    }

    public function openConversation(int $conversationId): void
    {
        abort_unless(static::canAccess(), 403);

        $conversation = GeminiChatConversation::query()
            ->where('user_id', AuthenticatedUser::id())
            ->findOrFail($conversationId);

        $this->activeConversationId = $conversation->id;
        $lastUserPrompt = null;
        $this->chatMessages = $conversation->messages()
            ->oldest('id')
            ->get()
            ->map(function ($message) use (&$lastUserPrompt): array {
                if ($message->role === 'user') {
                    $lastUserPrompt = $message->content;
                }

                return [
                    'id' => $message->id,
                    'role' => $message->role,
                    'text' => $message->content,
                    'image_url' => $message->image_path === null
                        ? null
                        : route('admin.ai-chat-images.show', [$message->conversation_id, $message->id]),
                    'mime_type' => $message->image_mime_type,
                    'source_prompt' => $message->role === 'assistant' ? $lastUserPrompt : null,
                    'created_at' => $message->created_at->format('d/m/Y H:i'),
                ];
            })
            ->all();
        $this->chatDraft = '';
        $this->chatError = null;
        $this->imageError = null;
        $this->uploadedPhoto = null;
    }

    public function deleteConversation(int $conversationId): void
    {
        abort_unless(static::canAccess(), 403);

        $conversation = GeminiChatConversation::query()
            ->where('user_id', AuthenticatedUser::id())
            ->with('messages')
            ->findOrFail($conversationId);

        foreach ($conversation->messages as $message) {
            if ($message->image_path !== null
                && Storage::disk('local')->exists($message->image_path)
                && ! Storage::disk('local')->delete($message->image_path)) {
                throw new RuntimeException('An AI chat image could not be deleted.');
            }
        }

        $conversation->delete();

        if ($this->activeConversationId === $conversationId) {
            $this->clearChat();
        }
    }

    private function currentConversation(): ?GeminiChatConversation
    {
        if ($this->activeConversationId === null) {
            return null;
        }

        return GeminiChatConversation::query()
            ->where('user_id', AuthenticatedUser::id())
            ->findOrFail($this->activeConversationId);
    }

    private function editUploadedPhoto(CloudflareMarketingAssistant $assistant, string $prompt): void
    {
        if (! $this->allowAiRequest()) {
            $this->imageError = 'Batas penggunaan tercapai. Coba lagi dalam satu menit.';

            return;
        }

        $imageContents = file_get_contents($this->uploadedPhoto->getRealPath());
        if ($imageContents === false) {
            $this->imageError = 'Foto tidak dapat dibaca. Coba pilih file lain.';

            return;
        }

        $imageMimeType = $this->uploadedPhoto->getMimeType();
        $imagePrompt = $prompt !== ''
            ? 'Edit foto yang diberikan sesuai instruksi ini: '.$prompt.'. Pertahankan subjek utama dan ciri-ciri penting pada foto asli; terapkan perubahan yang diminta tanpa mengganti subjek dengan gambar lain.'
            : 'Perindah foto yang diberikan dengan gaya fotografi produk kopi yang realistis. Pertahankan subjek utama dan ciri-ciri penting pada foto asli.';
        try {
            $modelImage = $this->prepareImageForEditing($imageContents, $imageMimeType);
        } catch (RuntimeException|UnexpectedValueException $exception) {
            report($exception);
            $this->imageError = 'Foto tidak dapat diproses untuk diedit. Coba pilih gambar lain.';

            return;
        }

        $this->isImageThinking = true;

        try {
            $image = $assistant->editImage($imagePrompt, [
                'mime_type' => $modelImage['mime_type'],
                'data' => base64_encode($modelImage['contents']),
            ]);
        } catch (RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception) {
            $this->imageError = $this->aiErrorMessage($exception);

            return;
        } finally {
            $this->isImageThinking = false;
        }

        $imageData = substr($image['data_uri'], strpos($image['data_uri'], ',') + 1);
        $generatedImageContents = base64_decode($imageData, true);
        if ($generatedImageContents === false) {
            $this->imageError = 'Gambar hasil AI tidak dapat dibaca.';

            return;
        }

        $userPrompt = $prompt !== '' ? $prompt : 'Buat versi visual yang lebih menarik dari foto ini.';

        try {
            $this->persistTurn(
                $userPrompt,
                'Gambar berhasil dibuat sesuai foto dan prompt Anda.',
                ['contents' => $imageContents, 'mime_type' => $imageMimeType],
                ['contents' => $generatedImageContents, 'mime_type' => $image['mime_type']],
            );
        } catch (Throwable $exception) {
            report($exception);
            $this->imageError = 'Gambar AI sudah dibuat, tetapi belum dapat disimpan ke riwayat percakapan.';

            return;
        }

        $this->chatDraft = '';
        $this->uploadedPhoto = null;
        $this->chatError = null;
        $this->imageError = null;
    }

    /**
     * @return array{contents: string, mime_type: string}
     */
    private function prepareImageForEditing(string $contents, string $mimeType): array
    {
        $dimensions = getimagesizefromstring($contents);
        if ($dimensions === false) {
            throw new UnexpectedValueException('The uploaded image dimensions could not be read.');
        }

        if ($dimensions[0] >= 512 || $dimensions[1] >= 512) {
            throw new UnexpectedValueException('The uploaded image exceeds the model reference image dimensions.');
        }

        return ['contents' => $contents, 'mime_type' => $mimeType];
    }

    /**
     * @param  array{contents: string, mime_type: string}|null  $userImage
     * @param  array{contents: string, mime_type: string}|null  $assistantImage
     */
    private function persistTurn(
        string $prompt,
        string $answer,
        ?array $userImage = null,
        ?array $assistantImage = null,
    ): void {
        $storedImagePaths = [];

        try {
            DB::transaction(function () use ($prompt, $answer, $userImage, $assistantImage, &$storedImagePaths): void {
                $conversation = $this->currentConversation();
                if ($conversation === null) {
                    $conversation = GeminiChatConversation::query()->create([
                        'user_id' => AuthenticatedUser::id(),
                        'title' => mb_substr($prompt !== '' ? $prompt : 'Percakapan AI', 0, 120),
                    ]);
                }

                $userImagePath = $userImage === null ? null : $this->storeChatImage($userImage, $storedImagePaths);
                $assistantImagePath = $assistantImage === null ? null : $this->storeChatImage($assistantImage, $storedImagePaths);

                $conversation->messages()->create([
                    'role' => 'user',
                    'content' => $prompt,
                    'image_path' => $userImagePath,
                    'image_mime_type' => $userImage['mime_type'] ?? null,
                ]);
                $conversation->messages()->create([
                    'role' => 'assistant',
                    'content' => $answer,
                    'image_path' => $assistantImagePath,
                    'image_mime_type' => $assistantImage['mime_type'] ?? null,
                ]);
                $conversation->touch();
                $this->activeConversationId = $conversation->id;
            });
        } catch (Throwable $exception) {
            foreach ($storedImagePaths as $storedImagePath) {
                Storage::disk('local')->delete($storedImagePath);
            }

            throw $exception;
        }

        $this->openConversation($this->activeConversationId);
    }

    /**
     * @param  array{contents: string, mime_type: string}  $image
     * @param  array<int, string>  $storedImagePaths
     */
    private function storeChatImage(array $image, array &$storedImagePaths): string
    {
        $extension = match ($image['mime_type']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new UnexpectedValueException('Unsupported image type for chat history.'),
        };
        $path = 'gemini-chat/'.AuthenticatedUser::id().'/'.Str::uuid().'.'.$extension;
        if (! Storage::disk('local')->put($path, $image['contents'])) {
            throw new RuntimeException('The chat image could not be saved.');
        }

        $storedImagePaths[] = $path;

        return $path;
    }

    private function allowAiRequest(): bool
    {
        $rateLimitKey = 'ai-marketing:'.AuthenticatedUser::id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 8)) {
            return false;
        }

        RateLimiter::hit($rateLimitKey, 60);

        return true;
    }

    private function aiErrorMessage(RuntimeException|RequestException|ConnectionException|UnexpectedValueException $exception): string
    {
        if ($exception instanceof RequestException) {
            $providerError = strtolower((string) $exception->response->body());
            $status = $exception->response->status();

            if (str_contains($providerError, 'deprecated') || str_contains($providerError, 'not available')) {
                return 'Model AI gambar yang dipilih sudah tidak tersedia. Periksa CLOUDFLARE_AI_IMAGE_EDIT_MODEL.';
            }

            if (in_array($status, [400, 422], true)) {
                $providerMessage = $exception->response->json('errors.0.message');
                if (is_string($providerMessage) && trim($providerMessage) !== '') {
                    $providerMessage = preg_replace('/[\r\n\t]+/', ' ', strip_tags($providerMessage)) ?? '';

                    return 'Cloudflare menolak data foto atau prompt: '.Str::limit(trim($providerMessage), 240);
                }

                return 'Cloudflare menolak data foto atau prompt. Pastikan foto berukuran di bawah 512 × 512 piksel.';
            }

            return match ($status) {
                401 => 'Cloudflare tidak menerima API token. Periksa CLOUDFLARE_API_TOKEN.',
                403 => 'Token Cloudflare tidak memiliki akses ke model yang dipilih. Periksa izin Workers AI pada token.',
                429 => 'Kuota gratis Cloudflare Workers AI hari ini habis. Coba lagi setelah kuota harian direset.',
                404 => 'Model Cloudflare Workers AI tidak ditemukan. Periksa konfigurasi model AI.',
                500, 502, 503, 504 => 'Layanan Cloudflare Workers AI sedang mengalami gangguan. Coba lagi beberapa saat.',
                default => 'Cloudflare Workers AI gagal memproses permintaan. Coba lagi beberapa saat lagi.',
            };
        }

        if ($exception instanceof ConnectionException) {
            return 'Tidak dapat terhubung ke Cloudflare Workers AI. Periksa koneksi internet server.';
        }

        if ($exception instanceof UnexpectedValueException) {
            return 'Cloudflare Workers AI mengirim jawaban dengan format yang tidak dikenali.';
        }

        return 'Cloudflare Workers AI belum siap. Periksa Account ID dan API token di .env.';
    }

    public static function canAccess(): bool
    {
        return in_array(UserRole::fromUserValue(AuthenticatedUser::get()?->role), [
            UserRole::Developer,
            UserRole::Admin,
            UserRole::Roastery,
        ], true);
    }
}
