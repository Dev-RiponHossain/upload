<?php

namespace App\Http\Controllers;

use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileUploadController extends Controller
{
    public function index()
    {
        $files = File::orderBy('created_at', 'desc')->get();
        return view('upload', compact('files'));
    }

    public function uploadChunk(Request $request)
    {
        // Set PHP configuration for large files
        ini_set('upload_max_filesize', '1024M');
        ini_set('post_max_size', '1024M');
        ini_set('max_execution_time', '300');
        ini_set('max_input_time', '300');
        ini_set('memory_limit', '512M');
        
        try {
            $file = $request->file('file');
            $resumableIdentifier = $request->input('resumableIdentifier');
            $resumableChunkNumber = $request->input('resumableChunkNumber');
            $resumableTotalChunks = $request->input('resumableTotalChunks');
            $resumableFilename = $request->input('resumableFilename');
            
            // Temp directory তৈরি করা
            $tempPath = storage_path('app/temp/' . $resumableIdentifier);
            
            if (!file_exists($tempPath)) {
                mkdir($tempPath, 0777, true);
            }
            
            // Chunk save করা
            $file->move($tempPath, $resumableChunkNumber);
            
            // Check করা সব chunks এসেছে কিনা
            $uploadedChunks = count(glob($tempPath . '/*'));
            
            if ($uploadedChunks == $resumableTotalChunks) {
                // Final file path
                $finalPath = storage_path('app/uploads');
                
                if (!file_exists($finalPath)) {
                    mkdir($finalPath, 0777, true);
                }
                
                $uniqueFileName = time() . '_' . $resumableFilename;
                $finalFile = $finalPath . '/' . $uniqueFileName;
                
                // সব chunks একসাথে merge করা
                $output = fopen($finalFile, 'wb');
                
                for ($i = 1; $i <= $resumableTotalChunks; $i++) {
                    $chunkFile = $tempPath . '/' . $i;
                    $chunk = fopen($chunkFile, 'rb');
                    stream_copy_to_stream($chunk, $output);
                    fclose($chunk);
                }
                
                fclose($output);
                
                // Get file info
                $fileSize = filesize($finalFile);
                $mimeType = mime_content_type($finalFile);
                $extension = pathinfo($resumableFilename, PATHINFO_EXTENSION);
                
                // Database এ save করা
                $fileRecord = File::create([
                    'original_name' => $resumableFilename,
                    'file_name' => $uniqueFileName,
                    'file_path' => 'uploads/' . $uniqueFileName,
                    'file_size' => $this->formatFileSize($fileSize),
                    'file_type' => $extension,
                    'mime_type' => $mimeType,
                    'status' => 'completed'
                ]);
                
                // Temp directory clean করা
                $this->deleteDirectory($tempPath);
                
                return response()->json([
                    'success' => true,
                    'message' => 'File uploaded successfully!',
                    'file' => $resumableFilename,
                    'size' => $this->formatFileSize($fileSize),
                    'id' => $fileRecord->id
                ]);
            }
            
            return response()->json([
                'success' => true,
                'uploaded' => $uploadedChunks,
                'total' => $resumableTotalChunks
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function destroy($id)
    {
        try {
            $file = File::findOrFail($id);
            
            // Delete physical file
            $filePath = storage_path('app/' . $file->file_path);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            
            // Delete from database
            $file->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'File deleted successfully!'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function download($id)
    {
        try {
            $file = File::findOrFail($id);
            $filePath = storage_path('app/' . $file->file_path);
            
            if (!file_exists($filePath)) {
                abort(404, 'File not found');
            }
            
            return response()->download($filePath, $file->original_name);
            
        } catch (\Exception $e) {
            abort(404, 'File not found');
        }
    }
    
    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }
        
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            
            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        
        return rmdir($dir);
    }
    
    private function formatFileSize($bytes)
    {
        if ($bytes === 0) return '0 Bytes';
        $k = 1024;
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes) / log($k));
        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }
}