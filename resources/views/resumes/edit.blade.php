<x-layouts.app :title="$resume->name">
    <a href="{{ route('resumes') }}" class="link text-sm">← {{ __('CVs') }}</a>

    <div class="mt-3">
        @if (\App\Workspaces\Coaching::active() || $resume->reviewNotes()->exists())
            <livewire:review.notes type="resume" :document-id="$resume->id" />
        @endif
        @if (\App\Workspaces\Coaching::active())
            <livewire:coaching.cv-templates :resume-id="$resume->id" />
        @endif
        @if ($resume->job_post_id !== null || $resume->changes()->exists())
            <livewire:resumes.tailoring :resume-id="$resume->id" />
        @endif
        <livewire:resumes.translation :resume-id="$resume->id" />
        <livewire:resumes.editor :resume-id="$resume->id" />
    </div>
</x-layouts.app>
