<?php

namespace App\Services\Students;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StudentImageService
{
    /**
     * Store an uploaded image file or base64 data URI for student, father, or mother.
     *
     * @param UploadedFile|string|null $source File or base64 data URI
     * @param string $category 'student', 'father', or 'mother'
     * @param string|null $oldPath Existing path to delete upon replacement
     * @return string|null Relative path e.g. 'uploads/students/student_12345_abc123.jpg'
     */
    public function saveImage($source, string $category = 'student', ?string $oldPath = null): ?string
    {
        if (empty($source)) {
            return null;
        }

        $subDir = ($category === 'student') ? 'students' : 'guardians';
        $prefix = $category . '_';
        $targetDir = public_path('uploads/' . $subDir);

        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        $relativePath = null;

        // 1. Handle standard UploadedFile instance
        if ($source instanceof UploadedFile) {
            if (!$source->isValid()) {
                return null;
            }
            $ext = strtolower($source->getClientOriginalExtension());
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'])) {
                $ext = 'jpg';
            }
            $filename = $prefix . time() . '_' . Str::random(8) . '.' . $ext;
            $source->move($targetDir, $filename);
            $relativePath = 'uploads/' . $subDir . '/' . $filename;
        }
        // 2. Handle Base64 Data URI string (e.g. data:image/jpeg;base64,/9j/4AAQ...)
        elseif (is_string($source) && preg_match('/^data:image\/(\w+);base64,/', $source, $matches)) {
            $imageType = strtolower($matches[1]);
            if ($imageType === 'jpeg') {
                $imageType = 'jpg';
            }
            if (!in_array($imageType, ['jpg', 'png', 'gif', 'webp', 'bmp'])) {
                $imageType = 'jpg';
            }
            $base64Data = substr($source, strpos($source, ',') + 1);
            $decodedData = base64_decode($base64Data);

            if ($decodedData !== false && strlen($decodedData) > 0) {
                $filename = $prefix . time() . '_' . Str::random(8) . '.' . $imageType;
                file_put_contents($targetDir . DIRECTORY_SEPARATOR . $filename, $decodedData);
                $relativePath = 'uploads/' . $subDir . '/' . $filename;
            }
        }
        // 3. Raw Base64 string fallback
        elseif (is_string($source) && strlen($source) > 100 && !str_contains($source, ' ') && !str_starts_with($source, 'uploads/')) {
            $decodedData = base64_decode($source, true);
            if ($decodedData !== false) {
                $filename = $prefix . time() . '_' . Str::random(8) . '.jpg';
                file_put_contents($targetDir . DIRECTORY_SEPARATOR . $filename, $decodedData);
                $relativePath = 'uploads/' . $subDir . '/' . $filename;
            }
        }

        // Safely unlink previous image if replaced
        if ($relativePath && $oldPath && $oldPath !== $relativePath) {
            $this->deleteImage($oldPath);
        }

        return $relativePath;
    }

    /**
     * Safely delete an existing image from public/uploads.
     *
     * @param string|null $path
     * @return bool
     */
    public function deleteImage(?string $path): bool
    {
        if (empty($path)) {
            return false;
        }

        // Normalize slashes
        $cleanPath = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);

        // Security check: ensure path is strictly within uploads/
        if (!str_starts_with($cleanPath, 'uploads' . DIRECTORY_SEPARATOR)) {
            return false;
        }

        $fullPath = public_path($cleanPath);
        if (file_exists($fullPath) && is_file($fullPath)) {
            return @unlink($fullPath);
        }

        return false;
    }

    /**
     * Process student, father, and mother photos on admission creation or update.
     *
     * @param Request $request
     * @param Student|null $student
     * @return array{photo: ?string, father_photo: ?string, mother_photo: ?string}
     */
    public function handleAdmissionImages(Request $request, ?Student $student = null): array
    {
        $existingStudentPhoto = $student?->photo;
        $existingFatherPhoto = $student?->guardian?->father_photo;
        $existingMotherPhoto = $student?->guardian?->mother_photo;

        // --- 1. Student Photo ---
        $photoPath = $existingStudentPhoto;
        if ($request->boolean('remove_photo')) {
            $this->deleteImage($existingStudentPhoto);
            $photoPath = null;
        } elseif ($request->hasFile('photo')) {
            $photoPath = $this->saveImage($request->file('photo'), 'student', $existingStudentPhoto);
        } elseif ($request->filled('photo_base64')) {
            $photoPath = $this->saveImage($request->input('photo_base64'), 'student', $existingStudentPhoto);
        }

        // --- 2. Father Photo ---
        $fatherPhotoPath = $existingFatherPhoto;
        if ($request->boolean('remove_father_photo')) {
            $this->deleteImage($existingFatherPhoto);
            $fatherPhotoPath = null;
        } elseif ($request->hasFile('father_photo')) {
            $fatherPhotoPath = $this->saveImage($request->file('father_photo'), 'father', $existingFatherPhoto);
        } elseif ($request->filled('father_photo_base64')) {
            $fatherPhotoPath = $this->saveImage($request->input('father_photo_base64'), 'father', $existingFatherPhoto);
        }

        // --- 3. Mother Photo ---
        $motherPhotoPath = $existingMotherPhoto;
        if ($request->boolean('remove_mother_photo')) {
            $this->deleteImage($existingMotherPhoto);
            $motherPhotoPath = null;
        } elseif ($request->hasFile('mother_photo')) {
            $motherPhotoPath = $this->saveImage($request->file('mother_photo'), 'mother', $existingMotherPhoto);
        } elseif ($request->filled('mother_photo_base64')) {
            $motherPhotoPath = $this->saveImage($request->input('mother_photo_base64'), 'mother', $existingMotherPhoto);
        }

        return [
            'photo' => $photoPath,
            'father_photo' => $fatherPhotoPath,
            'mother_photo' => $motherPhotoPath,
        ];
    }
}
