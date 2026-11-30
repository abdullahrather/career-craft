<div class="mt-5 border-t border-stone-200 pt-4 dark:border-stone-800">
    @if ($discount !== null)
        <p class="notice text-sm">{{ __('Code :code: :percent% off your next payment.', ['code' => $discount->code->formatted(), 'percent' => $discount->code->batch->percent_off]) }}</p>
    @endif
    <form wire:submit="redeem" class="mt-3 flex flex-wrap items-end gap-3">
        <label class="field min-w-0 flex-1" for="redeem-code">
            <span>{{ __('Have a code?') }}</span>
            <input id="redeem-code" type="text" wire:model="code" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD-EFGH-JKLM" @error('code') aria-invalid="true" aria-describedby="redeem-code-error" @enderror>
        </label>
        <button type="submit" class="button" wire:loading.attr="disabled">{{ __('Redeem') }}</button>
    </form>
    @error('code')
        <p id="redeem-code-error" class="field-error mt-2 text-sm" role="alert">{{ $message }}</p>
    @enderror
</div>
