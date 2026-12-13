<?php

use App\Actions\Tickets\CreateTicket;
use App\Concerns\ThrottlesUserActions;
use App\Enums\Locale;
use App\Models\Category;
use App\Models\Ticket;
use App\Rules\AllowedAttachment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('tickets.nav.new_ticket')] class extends Component {
    use ThrottlesUserActions, WithFileUploads;

    public string $subject = '';

    public string $description = '';

    public string $categoryId = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $attachments = [];

    public function mount(): void
    {
        $this->authorize('create', Ticket::class);
    }

    /**
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->active()->orderBy(Locale::current() === Locale::Arabic ? 'name_ar' : 'name_en')->get();
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
    }

    public function save(CreateTicket $createTicket): void
    {
        $this->authorize('create', Ticket::class);

        $this->validate([
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'categoryId' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            ...AllowedAttachment::rules(),
        ]);

        $this->throttle('tickets.create', 5, 'subject');

        $ticket = $createTicket->handle(
            auth()->user(),
            $this->subject,
            $this->description,
            $this->categoryId === '' ? null : Category::find($this->categoryId),
            attachments: $this->attachments,
        );

        session()->flash('status', __('tickets.create.created', ['reference' => $ticket->reference]));

        $this->redirectRoute('tickets.show', $ticket, navigate: true);
    }
}; ?>

<section class="mx-auto w-full max-w-3xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">{{ __('tickets.create.heading') }}</flux:heading>
        <flux:subheading>{{ __('tickets.create.subheading') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="subject" :label="__('tickets.fields.subject')" :placeholder="__('tickets.create.subject_placeholder')" maxlength="200" required autofocus dir="auto" />

        <flux:select wire:model="categoryId" :label="__('tickets.fields.category')" :placeholder="__('tickets.create.category_placeholder')">
            @foreach ($this->categories as $category)
                <flux:select.option :value="$category->id" wire:key="category-{{ $category->id }}">{{ $category->name() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:textarea wire:model="description" :label="__('tickets.fields.description')" :placeholder="__('tickets.create.description_placeholder')" rows="6" maxlength="10000" required dir="auto" />

        <x-tickets.attachment-input :files="$attachments" />

        <div class="flex justify-end gap-2">
            <flux:button :href="route('tickets.index')" variant="ghost" wire:navigate>{{ __('app.cancel') }}</flux:button>
            <flux:button type="submit" variant="primary" data-test="submit-ticket">{{ __('tickets.create.submit') }}</flux:button>
        </div>
    </form>
</section>
