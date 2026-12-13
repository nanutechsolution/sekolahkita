<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function staffIndex(Request $request, Student $student)
    {
        abort_unless($request->user()->can('view', $student), 403);

        return view('documents', [
            'student' => $student,
            'documents' => $student->documents()->latest()->get(),
            'canUpload' => $request->user()->can('create', StudentDocument::class),
            'backUrl' => '/admin/students',
        ]);
    }

    public function portalIndex(Request $request)
    {
        $user = $request->user();
        $student = $user->role === Role::Student
            ? $user->ownStudent
            : $user->guardianStudents()->when($request->integer('student_id'), fn ($q) => $q->whereKey($request->integer('student_id')))->first();

        abort_if(! $student, 404);

        return view('documents', [
            'student' => $student,
            'documents' => $student->documents()->latest()->get(),
            'canUpload' => false,
            'backUrl' => route('portal'),
        ]);
    }

    public function store(Request $request, Student $student)
    {
        abort_unless($request->user()->can('create', StudentDocument::class) && $request->user()->can('view', $student), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:foto,dokumen_pendukung,lainnya'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('file');
        $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs(
            "students/{$student->school_id}/{$student->id}",
            $filename,
            'local'
        );

        StudentDocument::create([
            'foundation_id' => $student->foundation_id,
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'disk' => 'local',
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Dokumen tersimpan secara privat.');
    }

    public function download(Request $request, StudentDocument $document)
    {
        abort_unless($request->user()->can('view', $document), 403);
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk($document->disk)->download($document->path, $document->title);
    }

    public function destroy(Request $request, StudentDocument $document)
    {
        abort_unless($request->user()->can('delete', $document), 403);

        Storage::disk($document->disk)->delete($document->path);
        $document->delete();

        return back()->with('success', 'Dokumen dihapus.');
    }
}
