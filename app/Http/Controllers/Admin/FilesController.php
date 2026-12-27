<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AdminController;
use App\Http\Requests\Files\BulkDeleteFilesRequest;
use App\Http\Requests\Files\CreateDirectoryRequest;
use App\Http\Requests\Files\FilePathRequest;
use App\Http\Requests\Files\IndexFilesRequest;
use App\Models\File;
use App\Services\Files\FileStorageService;
use App\Services\ModelAuthorizer as Authorizer;
use App\Support\Media\ImageConversions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Intervention\Image\Laravel\Facades\Image;

class FilesController extends AdminController
{
    public function __construct(
        public Authorizer $authorizer,
        protected FileStorageService $fileStorage
    ) {}

    public function index(IndexFilesRequest $request): InertiaResponse|RedirectResponse
    {
        try {
            $path = $this->fileStorage->normalizeFilePath($request->validated('path') ?? 'public/files');
        } catch (\InvalidArgumentException) {
            abort(400, 'Invalid path format');
        }

        if (! $request->user()->can('viewDirectory', [File::class, $path])) {
            $fallback = $this->fileStorage->fallbackDirectory($request->user(), $this->authorizer);

            if ($fallback !== null) {
                return $this->redirectResponse('files.index', ['path' => $fallback])
                    ->with('info', __('files.messages.redirected_to_tenant_folder'));
            }

            throw new AuthorizationException(__('files.errors.no_filesystem_access'));
        }

        ['files' => $files, 'directories' => $directories, 'path' => $currentDirectory] = $this->fileStorage->listDirectory($path);

        $user = $request->user();

        return Inertia::render('Admin/Files/Index', [
            'files' => $files,
            'directories' => $directories,
            'path' => $currentDirectory,
            // Actions on what this folder lists; the UI hides what the actor cannot do.
            'abilities' => [
                'upload' => $user->can('createInDirectory', [File::class, $currentDirectory]),
                'createDirectory' => $user->can('createInDirectory', [File::class, $currentDirectory]),
                'deleteDirectory' => $user->can('deleteDirectory', [File::class, $currentDirectory]),
                'update' => $user->can('updateInDirectory', [File::class, $currentDirectory]),
                'delete' => $user->can('deleteInDirectory', [File::class, $currentDirectory]),
            ],
        ]);
    }

    public function createDirectory(CreateDirectoryRequest $request): RedirectResponse
    {
        try {
            $path = $this->fileStorage->normalizeFilePath($request->validated('path'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['path' => __('files.errors.invalid_directory_path')]);
        }

        $name = trim($request->validated('name'));

        if (! $request->user()->can('createInDirectory', [File::class, $path])) {
            throw new AuthorizationException(__('files.errors.no_create_directory_permission'));
        }

        $newDirectoryPath = $path.'/'.$name;

        if (Storage::exists($newDirectoryPath)) {
            return back()->withErrors(['name' => 'Aplankas su tokiu pavadinimu jau egzistuoja.']);
        }

        try {
            if (! Storage::makeDirectory($newDirectoryPath)) {
                throw new \Exception('Failed to create directory');
            }

            Log::info('Directory created', [
                'path' => $newDirectoryPath,
                'user_id' => $request->user()->id,
                'name' => $name,
            ]);

            return back()->with('success', __('files.messages.directory_created', ['name' => $name]));
        } catch (\Exception $e) {
            Log::error('Error creating directory', [
                'path' => $newDirectoryPath,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
                'name' => $name,
            ]);

            return back()->withErrors(['error' => __('files.errors.create_directory_failed')]);
        }
    }

    public function compressImage(FilePathRequest $request): RedirectResponse
    {
        try {
            $path = $this->fileStorage->normalizeFilePath($request->validated('path'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => __('files.errors.invalid_file_path')]);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return back()->withErrors(['error' => __('files.errors.not_compressible')]);
        }

        $directoryPath = dirname($path);
        if (! $request->user()->can('updateInDirectory', [File::class, $directoryPath])) {
            throw new AuthorizationException(__('files.errors.no_modify_permission'));
        }

        if (! \Storage::exists($path) || \Storage::directoryExists($path)) {
            return back()->withErrors(['error' => __('files.errors.file_not_found')]);
        }

        try {
            $fullLocalPath = storage_path('app/'.$path);
            $originalSize = filesize($fullLocalPath) ?: 0;

            if (! ImageConversions::isRasterFile($fullLocalPath)) {
                return back()->withErrors(['error' => __('files.errors.not_compressible')]);
            }

            $image = Image::decodePath($fullLocalPath);
            $image->scaleDown(width: 1600);
            $quality = $originalSize > 2 * 1024 * 1024 ? 72 : 78; // 2MB threshold

            $image->encodeUsingFileExtension($extension, ...($extension === 'png' ? ['strip' => true] : ['quality' => $quality, 'strip' => true]))
                ->save($fullLocalPath);
            clearstatcache();
            $newSize = filesize($fullLocalPath) ?: $originalSize;
            $saved = $originalSize > 0 ? round((1 - $newSize / $originalSize) * 100) : 0;

            Log::info('Image compressed', [
                'path' => $path,
                'converted_to_webp' => false,
                'original_size' => $originalSize,
                'new_size' => $newSize,
                'percent_saved' => $saved,
                'user_id' => $request->user()->id,
            ]);

            $fileName = basename($path);
            $msg = __('files.messages.image_optimised', ['percent' => $saved]);

            return back()->with('success', $fileName.' – '.$msg)->with('data', [
                'path' => $path,
                'percent_saved' => $saved,
                'new_size' => $newSize,
                'converted' => false,
            ]);
        } catch (\Exception $e) {
            Log::error('Image compression failed', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['error' => __('files.errors.compress_failed', ['error' => $e->getMessage()])]);
        }
    }

    public function delete(FilePathRequest $request): RedirectResponse
    {
        try {
            $path = $this->fileStorage->normalizeFilePath($request->validated('path'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => __('files.errors.invalid_file_path')]);
        }

        $directoryPath = dirname($path);
        if (! $request->user()->can('deleteInDirectory', [File::class, $directoryPath])) {
            throw new AuthorizationException(__('files.errors.no_delete_permission'));
        }

        if (! Storage::exists($path)) {
            return back()->withErrors(['file' => __('files.errors.file_not_found')]);
        }

        if (Storage::directoryExists($path)) {
            return back()->withErrors(['file' => __('files.errors.cannot_delete_directory_this_way')]);
        }

        $fileName = basename($path);

        try {
            if (! Storage::delete($path)) {
                throw new \Exception('Failed to delete file');
            }

            Log::info('File deleted', [
                'path' => $path,
                'user_id' => $request->user()->id,
                'file_name' => $fileName,
            ]);

            return back()->with('success', __('files.messages.file_deleted', ['name' => $fileName]));
        } catch (\Exception $e) {
            Log::error('Error deleting file', [
                'path' => $path,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
                'file_name' => $fileName,
            ]);

            return back()->withErrors(['error' => __('files.errors.delete_failed')]);
        }
    }

    public function bulkDelete(BulkDeleteFilesRequest $request): RedirectResponse
    {
        $paths = $request->validated('paths');
        $deletedCount = 0;
        $errors = [];
        $skippedCount = 0;
        $authorizedPaths = [];

        foreach ($paths as $path) {
            try {
                $validatedPath = $this->fileStorage->normalizeFilePath($path);
            } catch (\InvalidArgumentException) {
                $errors[] = __('files.errors.bulk_invalid_path', ['name' => basename($path)]);
                $skippedCount++;

                continue;
            }

            if (! $request->user()->can('deleteInDirectory', [File::class, dirname($validatedPath)])) {
                throw new AuthorizationException(__('files.errors.bulk_no_delete_permission', ['name' => basename($path)]));
            }

            $authorizedPaths[] = $validatedPath;
        }

        foreach ($authorizedPaths as $validatedPath) {
            try {
                if (! Storage::exists($validatedPath)) {
                    $errors[] = __('files.errors.bulk_file_not_found', ['name' => basename($validatedPath)]);
                    $skippedCount++;

                    continue;
                }

                if (Storage::directoryExists($validatedPath)) {
                    $errors[] = __('files.errors.bulk_is_directory', ['name' => basename($validatedPath)]);
                    $skippedCount++;

                    continue;
                }

                if (! Storage::delete($validatedPath)) {
                    throw new \Exception('Failed to delete file');
                }

                $deletedCount++;

                Log::info('Bulk file deleted', [
                    'path' => $validatedPath,
                    'user_id' => $request->user()->id,
                    'file_name' => basename($validatedPath),
                ]);

            } catch (\Exception $e) {
                $errors[] = __('files.errors.bulk_delete_error', ['name' => basename($validatedPath)]);
                $skippedCount++;
                Log::error('Bulk delete error', [
                    'path' => $validatedPath,
                    'user_id' => $request->user()->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->bulkDeleteResponse($deletedCount, $skippedCount, $errors);
    }

    /** @param  list<string>  $errors */
    private function bulkDeleteResponse(int $deletedCount, int $skippedCount, array $errors): RedirectResponse
    {
        $listedErrors = implode(', ', array_slice($errors, 0, 3));
        $more = count($errors) > 3 ? ' '.__('files.messages.and_more', ['count' => count($errors) - 3]) : '';

        if ($deletedCount > 0 && $skippedCount === 0) {
            return back()->with('success', trans_choice('files.messages.bulk_deleted', $deletedCount, ['count' => $deletedCount]));
        }

        if ($deletedCount > 0) {
            $message = trans_choice('files.messages.bulk_deleted_partial', $deletedCount, ['count' => $deletedCount]);

            if ($errors !== []) {
                $message .= '. '.__('files.messages.bulk_skipped', ['count' => $skippedCount, 'files' => $listedErrors]).$more;
            }

            return back()->with('warning', $message);
        }

        $errorMessage = __('files.errors.bulk_delete_all_failed');

        if ($errors !== []) {
            $errorMessage .= ' '.__('files.messages.bulk_errors', ['files' => $listedErrors]).$more;
        }

        return back()->withErrors(['error' => $errorMessage]);
    }

    public function deleteDirectory(FilePathRequest $request): RedirectResponse
    {
        try {
            $path = $this->fileStorage->normalizeFilePath($request->validated('path'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => __('files.errors.invalid_folder_path')]);
        }

        if ($path === 'public/files') {
            return back()->withErrors(['error' => __('files.errors.cannot_delete_root')]);
        }

        $parentDirectory = dirname($path);
        if (! $request->user()->can('deleteDirectory', [File::class, $parentDirectory])) {
            throw new AuthorizationException(__('files.errors.no_directory_delete_permission'));
        }

        if (! Storage::directoryExists($path)) {
            return back()->withErrors(['directory' => __('files.errors.directory_not_found')]);
        }

        $files = Storage::files($path);
        $subdirectories = Storage::directories($path);

        if (count($files) > 0 || count($subdirectories) > 0) {
            return back()->withErrors(['directory' => __('files.errors.directory_not_empty')]);
        }

        $directoryName = basename($path);

        try {
            if (! Storage::deleteDirectory($path)) {
                throw new \Exception('Failed to delete directory');
            }

            Log::info('Directory deleted', [
                'path' => $path,
                'user_id' => $request->user()->id,
                'directory_name' => $directoryName,
            ]);

            return back()->with('success', __('files.messages.directory_deleted', ['name' => $directoryName]));
        } catch (\Exception $e) {
            Log::error('Error deleting directory', [
                'path' => $path,
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
                'directory_name' => $directoryName,
            ]);

            return back()->withErrors(['error' => __('files.errors.delete_directory_failed')]);
        }
    }
}
