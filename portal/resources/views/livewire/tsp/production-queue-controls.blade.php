<details class="ws-accordion" wire:key="production-queue-controls" style="margin-top:18px;">
    <summary>Search the queue</summary>
    <div class="ws-accordion-body ws-field">
    <label class="ws-label" for="queue-search">Search tickets</label>
    <input id="queue-search" type="search" class="ws-input" wire:model.live.debounce.300ms="filters.query" placeholder="Search tickets">
    </div>
</details>
