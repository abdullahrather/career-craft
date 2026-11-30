<div>
    @if ($workspace !== null)
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="card flex flex-col gap-4 self-start" aria-labelledby="question-bank">
                <div>
                    <h3 id="question-bank" class="card-title">{{ __('Question bank') }}</h3>
                    <p class="muted mt-1 text-sm">{{ __('Interview questions your candidates practise. They show on each application\'s practice page.') }}</p>
                </div>
                @if ($questions->isNotEmpty())
                    <ol class="flex list-decimal flex-col gap-2 pl-5 text-sm">
                        @foreach ($questions as $item)
                            <li wire:key="question-{{ $item->id }}">
                                <span class="wrap-break-word">{{ $item->question }}</span>
                                <button type="button" wire:click="removeQuestion({{ $item->id }})" class="link ml-2 text-xs" aria-label="{{ __('Remove the question: :question', ['question' => \Illuminate\Support\Str::limit($item->question, 60)]) }}">{{ __('Remove') }}</button>
                            </li>
                        @endforeach
                    </ol>
                @endif
                <form wire:submit="addQuestion" class="flex flex-col gap-3">
                    <x-wire.input model="question" :label="__('Add a question')" maxlength="{{ \App\Models\WorkspaceQuestion::MAX }}" />
                    <button type="submit" class="button self-start" wire:loading.attr="disabled" wire:target="addQuestion">{{ __('Add') }}</button>
                </form>
            </section>

            <section class="card flex flex-col gap-4 self-start" aria-labelledby="cv-templates">
                <div>
                    <h3 id="cv-templates" class="card-title">{{ __('CV templates') }}</h3>
                    <p class="muted mt-1 text-sm">{{ __('Looks saved from a candidate\'s CV: open a candidate, then save or apply one on their CV\'s page.') }}</p>
                </div>
                @if ($templates->isEmpty())
                    <p class="muted text-sm">{{ __('None saved yet.') }}</p>
                @else
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach ($templates as $template)
                            <li wire:key="template-{{ $template->id }}" class="flex items-center justify-between gap-3">
                                <span class="min-w-0 wrap-break-word">{{ $template->name }} <span class="muted">· {{ \App\Models\Resume::templateOptions()[$template->template]['name'] ?? $template->template }}</span></span>
                                <button type="button" wire:click="removeTemplate({{ $template->id }})" wire:confirm="{{ __('Remove the template :name? CVs that use it keep their look.', ['name' => $template->name]) }}" class="link text-xs">{{ __('Remove') }}</button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
</div>
