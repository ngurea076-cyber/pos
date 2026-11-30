<div class="space-y-6">
    <div class="flex items-center justify-between gap-3"><div class="min-w-0"><h1 class="truncate text-2xl font-bold text-ink sm:text-3xl">Inventory · {{ $section === 'actions' ? 'Actions' : 'Records' }}</h1><p class="truncate text-sm text-slate-500">{{ $section === 'actions' ? 'Choose an inventory operation.' : 'Review every serialized stock movement.' }}</p></div>@if($section==='actions')<button wire:click="openSerialSearch" class="btn-muted shrink-0 gap-2 px-3 py-2"><i data-lucide="search" class="size-4"></i><span class="hidden sm:inline">Track serial</span></button>@endif</div>

    @if($section === 'actions')
    <section>
        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([['stock_intake','arrow-down-to-line','Stock intake','Receive stock'],['reseller_takeout','send','Reseller take-out','Send to reseller'],['wholesaler_return','undo-2','Supplier return','Return to supplier'],['supplier_restock','package-check','Supplier return to stock','Restore returned serials'],['customer_return','rotate-ccw','Customer return','Restore sold unit']] as [$type,$icon,$title,$caption])
                <button wire:click="openAction('{{ $type }}')" class="card flex items-center gap-3 p-4 text-left transition hover:border-brand-500 hover:shadow-md"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><i data-lucide="{{ $icon }}" class="size-5"></i></span><span class="min-w-0"><b class="block truncate text-sm">{{ $title }}</b><small class="hidden text-slate-500 sm:block">{{ $caption }}</small></span></button>
            @endforeach
        </div>
    </section>
    @if($showSerialSearch)<div wire:click.self="$set('showSerialSearch',false)" class="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4"><form wire:submit="searchSerial" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><div class="mb-5 flex items-start justify-between"><div><h2 class="text-xl font-bold">Track a serial</h2><p class="text-sm text-slate-500">Enter the exact serial code.</p></div><button type="button" wire:click="$set('showSerialSearch',false)" class="text-slate-400"><i data-lucide="x" class="size-5"></i></button></div><div class="relative"><i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"></i><input wire:model="serialSearch" class="input pl-9" placeholder="Serial code" autofocus></div>@error('serialSearch')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<div class="mt-6 flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showSerialSearch',false)" class="btn-muted">Cancel</button><button class="btn-primary gap-2"><i data-lucide="arrow-right" class="size-4"></i>View history</button></div></form></div>@endif
    @endif

    @if($section === 'records')
    @php($labels=['stock_intake'=>'Stock intake','reseller_takeout'=>'Reseller take-out','reseller_return'=>'Reseller return','wholesaler_return'=>'Supplier return','supplier_restock'=>'Supplier return to stock','customer_return'=>'Customer return','sale'=>'Sale'])
    @php($states=['sold'=>'Sold','in_stock'=>'In stock','with_reseller'=>'Take-out','returned_to_supplier'=>'Returned to supplier'])
    <section class="card p-4 sm:p-5">
        <div class="mb-4 flex w-full items-start justify-end gap-2">
            <form wire:submit="searchSerial" class="ml-auto flex min-w-0 flex-1 gap-2 sm:flex-none">
                <div class="relative min-w-0 flex-1 sm:w-72"><i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-slate-400"></i><input wire:model="serialSearch" class="input py-2 pl-8 text-xs sm:text-sm" placeholder="Search exact serial code">@error('serialSearch')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <button class="btn-primary shrink-0 px-2.5 py-2" title="View serial history"><i data-lucide="arrow-right" class="size-3.5"></i><span class="hidden lg:inline">View history</span></button>
            </form>
            <button wire:click="$set('showFilters',true)" class="btn-muted relative shrink-0 gap-2 px-2.5 py-2"><i data-lucide="list-filter" class="size-3.5"></i><span class="hidden sm:inline">Filters</span>@php($activeFilters=collect([$stateFilter,$supplierFilter,$resellerFilter,$recordsSearch,$periodFilter])->filter()->count()) @if($activeFilters)<span class="grid size-5 place-items-center rounded-full bg-brand-600 text-[10px] text-white">{{ $activeFilters }}</span>@endif</button>
        </div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="table-head"><tr><th class="py-3">Name</th><th>State</th><th class="w-16 text-right">View</th></tr></thead><tbody class="divide-y">
            @forelse($records as $record)
                @php($intakeMatch=[])
                @php($intakeId=$record->type==='stock_intake' && preg_match('/^INTAKE-(\d+)$/',$record->reference??'',$intakeMatch)?(int)$intakeMatch[1]:null)
                @php($productStates=$intakeId?($intakeStates[$intakeId]??collect()):($record->product?->serials->pluck('status')->unique()??collect()))
                @php($displayState=$record->serial?->status??($productStates->count()===1?$productStates->first():($productStates->count()>1?'mixed':null)))
                <tr class="{{ $record->is_invalid?'bg-red-50/60 opacity-75':'' }}"><td class="min-w-0 py-3 pr-3"><b class="block max-w-[13rem] truncate sm:max-w-lg" title="{{ $record->product?->name }}">{{ $record->product?->name??'Deleted product' }}</b><small class="text-slate-500">{{ $labels[$record->type]??$record->type }} · {{ $record->happened_at->format('d M Y') }}</small>@if($record->is_invalid)<span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700">Deleted / invalid</span>@elseif($record->edit_count)<span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700">Edited {{ $record->edit_count }}×</span>@endif</td><td><span class="whitespace-nowrap rounded-full bg-slate-100 px-2 py-1 text-xs font-medium">{{ $displayState==='mixed'?'Mixed':($states[$displayState]??'—') }}</span></td><td class="text-right"><button wire:click="viewRecord({{ $record->id }})" class="inline-grid size-9 place-items-center rounded-lg text-brand-700 hover:bg-brand-50" title="View full record" aria-label="View full record"><i data-lucide="eye" class="size-5"></i></button></td></tr>
            @empty<tr><td colspan="3" class="py-12 text-center text-slate-500">No inventory records match these filters.</td></tr>@endforelse
        </tbody></table></div><div class="mt-4">{{ $records->links() }}</div>
    </section>
    @if($showFilters)<div wire:click.self="$set('showFilters',false)" class="fixed inset-0 z-50 bg-slate-950/50"><aside class="ml-auto flex h-full w-full max-w-sm flex-col bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-slate-100 p-5"><div><h2 class="text-lg font-bold">Filter records</h2><p class="text-xs text-slate-500">Narrow the inventory history.</p></div><button wire:click="$set('showFilters',false)" class="text-2xl text-slate-400"><i data-lucide="x" class="size-5"></i></button></div><div class="flex-1 space-y-5 overflow-y-auto p-5"><div><label class="label">Time period</label><select wire:model="periodFilter" class="input"><option value="">All time</option><option value="1">Today</option><option value="3">Last 3 days</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="60">Last 60 days</option><option value="90">Last 90 days</option></select></div><div><label class="label">State</label><select wire:model="stateFilter" class="input"><option value="">All states</option><option value="sold">Sold</option><option value="in_stock">In stock</option><option value="with_reseller">Take-out</option><option value="returned_to_supplier">Returned to supplier</option></select></div><div><label class="label">Supplier</label><select wire:model="supplierFilter" class="input"><option value="">All suppliers</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div><div><label class="label">Reseller</label><select wire:model="resellerFilter" class="input"><option value="">All resellers</option>@foreach($resellers as $reseller)<option value="{{ $reseller->id }}">{{ $reseller->name }}</option>@endforeach</select></div><div><label class="label">Product or serial</label><input wire:model="recordsSearch" class="input" placeholder="Search product name or serial code"></div></div><div class="flex justify-end gap-2 border-t border-slate-100 p-5"><button wire:click="clearFilters" class="btn-muted">Clear</button><button wire:click="$set('showFilters',false)" class="btn-primary">Apply filters</button></div></aside></div>@endif
    @if($viewedRecord && ! in_array($viewedRecord->type, ['sale','reseller_takeout'], true))
        <div wire:click.self="closeRecord" class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-slate-950/50 p-4"><section class="my-auto w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="truncate text-xl font-bold">{{ $viewedRecord->product?->name??'Inventory record' }}</h2><p class="text-sm text-slate-500">{{ $labels[$viewedRecord->type]??$viewedRecord->type }} @if($viewedRecord->is_invalid)<span class="ml-2 font-bold text-red-600">Deleted / invalid</span>@elseif($viewedRecord->edit_count)<span class="ml-2 font-bold text-amber-600">Edited {{ $viewedRecord->edit_count }}×</span>@endif</p></div><button wire:click="closeRecord" class="text-2xl text-slate-400"><i data-lucide="x" class="size-5"></i></button></div><div class="mt-5 grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-5"><div><small class="block text-slate-500">Action date</small><b>{{ $viewedRecord->happened_at->format('d M Y') }}</b><span class="block text-xs text-slate-500">{{ $viewedRecord->happened_at->format('H:i') }}</span></div><div><small class="block text-slate-500">Supplier</small><b>{{ $viewedRecord->supplier?->name??'—' }}</b></div><div><small class="block text-slate-500">Quantity</small><b>{{ $viewedRecord->quantity > 0 ? '+' : '' }}{{ $viewedRecord->quantity }}</b></div><div><small class="block text-slate-500">Reseller</small><b>{{ $viewedRecord->reseller?->name??'—' }}</b></div><div><small class="block text-slate-500">Recorded by</small><b>{{ $viewedRecord->user?->name??'—' }}</b></div></div>@if($viewedRecord->invalid_reason)<p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700"><b>Invalid reason:</b> {{ $viewedRecord->invalid_reason }}</p>@endif @if($viewedRecord->notes)<div class="mt-4"><span class="label">Notes</span><p class="rounded-xl border border-slate-200 p-3 text-sm">{{ $viewedRecord->notes }}</p></div>@endif<div class="mt-5"><div class="mb-2 flex justify-between"><h3 class="font-bold">{{ $viewedRecord->type==='stock_intake'?'Serials in this intake':'Involved serial' }}</h3><span class="text-xs text-slate-500">{{ $viewedSerials->count() }} total</span></div><div class="max-h-80 divide-y overflow-y-auto rounded-xl border border-slate-200">@forelse($viewedSerials as $serial)<div class="flex items-center justify-between gap-3 p-3"><code class="min-w-0 truncate text-sm">{{ $serial->serial }}</code><span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-xs font-medium">{{ $states[$serial->status]??$serial->status }}</span></div>@empty<div class="p-8 text-center text-sm text-slate-500">No serial codes are linked to this record.</div>@endforelse</div></div><div class="mt-6 flex flex-wrap justify-end gap-2">@unless($viewedRecord->is_invalid)<button wire:click="editViewedRecord" class="btn-muted"><i data-lucide="pencil" class="mr-2 size-4"></i>Edit</button>@if(auth()->user()->isAdmin())<button wire:click="$set('correctionReason','')" onclick="setTimeout(()=>document.getElementById('inventory-delete-reason')?.focus(),100)" class="btn-muted border-red-200 text-red-700">Delete / invalidate</button>@endif @endunless<button wire:click="closeRecord" class="btn-primary">Close</button></div></section></div>
    @endif
    @if($showCorrectionForm)<div class="fixed inset-0 z-[60] grid place-items-center bg-slate-950/55 p-4"><form wire:submit="saveViewedRecordCorrection" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl"><h2 class="text-xl font-bold">Correct inventory record</h2><p class="text-sm text-slate-500">The original and corrected versions will remain in the audit history.</p><div class="mt-5 space-y-4"><div><label class="label">Action date and time</label><input wire:model="correctionDate" type="datetime-local" class="input"></div><div><label class="label">Notes</label><textarea wire:model="correctionNotes" class="input min-h-20"></textarea></div><div><label class="label">Reason for correction</label><textarea wire:model="correctionReason" class="input min-h-20" required></textarea>@error('correctionReason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div></div><div class="mt-6 flex justify-end gap-2"><button type="button" wire:click="$set('showCorrectionForm',false)" class="btn-muted">Cancel</button><button class="btn-primary">Save correction</button></div></form></div>@endif
    @if($showInvalidationForm)<div class="fixed inset-0 z-[60] grid place-items-center bg-slate-950/55 p-4"><form wire:submit="invalidateViewedRecord" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"><h2 class="text-xl font-bold text-red-700">Invalidate inventory record</h2><p class="mt-1 text-sm text-slate-600">The record remains visible as deleted and its stock effect is reversed.</p><div class="mt-5"><label class="label">Reason</label><textarea wire:model="correctionReason" class="input min-h-24" required autofocus></textarea>@error('correctionReason')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div><div class="mt-6 flex justify-end gap-2"><button type="button" wire:click="$set('showInvalidationForm',false)" class="btn-muted">Cancel</button><button class="btn-primary bg-red-600 hover:bg-red-700">Confirm deletion</button></div></form></div>@endif
    @endif

    @if($section === 'records' && $viewedRecord?->type === 'sale')
        @include('livewire.partials.inventory-sale-record-modal')
    @endif
    @if($section === 'records' && $viewedRecord?->type === 'reseller_takeout')
        @include('livewire.partials.inventory-takeout-record-modal')
    @endif

    @if($action)
        <div wire:click.self="closeAction" class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-slate-950/50 p-4">
            <form wire:submit="{{ match($action){'stock_intake'=>'saveIntake','reseller_takeout'=>'saveTakeout','wholesaler_return'=>'saveWholesalerReturn','supplier_restock'=>'saveSupplierRestock','customer_return'=>'findCustomerReturnOrder'} }}" class="my-auto w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="mb-5 flex justify-between gap-3"><div><h2 class="text-xl font-bold">{{ ['stock_intake'=>'Stock intake','reseller_takeout'=>'Reseller take-out','wholesaler_return'=>'Supplier return','supplier_restock'=>'Supplier return to stock','customer_return'=>'Customer return'][$action] }}</h2><p class="text-sm text-slate-500">{{ ['stock_intake'=>'Add serialized units to available stock.','reseller_takeout'=>'Assign available units to a reseller.','wholesaler_return'=>'Return an available unit to a supplier.','supplier_restock'=>'Restore serials previously returned to a supplier.','customer_return'=>'Return a previously sold unit to stock.'][$action] }}</p></div><button type="button" wire:click="closeAction" class="text-2xl text-slate-400"><i data-lucide="x" class="size-5"></i></button></div>

                <div class="space-y-4">
                    @if($action==='stock_intake')
                        <div>@include('livewire.partials.product-autocomplete')</div>
                        <div>@include('livewire.partials.supplier-autocomplete')</div>
                        <div><label class="label">Date</label><input wire:model="intakeDate" type="date" class="input"></div>
                        <div><label class="label">Serial prefix <span class="normal-case text-slate-400">(optional)</span></label><input wire:model="prefix" class="input" placeholder="e.g. SN-"></div>
                        <div x-data="{ bulkSerialsOpen: false }">
                            <button type="button" @click="bulkSerialsOpen = !bulkSerialsOpen" class="flex w-full items-center justify-between gap-2 text-left">
                                <span class="label mb-0">Generate serials in bulk</span>
                                <i data-lucide="chevron-down" class="size-4 text-slate-500 transition-transform" :class="bulkSerialsOpen ? 'rotate-180' : ''"></i>
                            </button>
                            <div x-show="bulkSerialsOpen" class="mt-2 grid grid-cols-[1fr_1fr_auto] items-end gap-2">
                                <div><label class="mb-1 block text-xs text-slate-500">Start number</label><input wire:model="startNumber" inputmode="numeric" class="input" placeholder="e.g. 001"></div>
                                <div><label class="mb-1 block text-xs text-slate-500">Quantity</label><input wire:model="intakeQuantity" type="number" min="1" max="10000" class="input" placeholder="e.g. 20"></div>
                                <button type="button" wire:click="generateSerialCodes" class="btn-primary px-3 py-2.5">Generate</button>
                            </div>
                            @error('startNumber')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @error('intakeQuantity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            <p class="mt-1 text-xs text-slate-500">Creates sequential codes from the prefix, starting number, and quantity.</p>
                        </div>
                        <div>
                            <label class="label">Or add a single serial code</label>
                            <div class="flex items-center gap-2">
                                @if($prefix)<span class="shrink-0 text-xs font-semibold text-slate-400">{{ $prefix }}</span>@endif
                                <input wire:model="serialCodeInput" wire:keydown.enter.prevent="addSerialCode" class="input" placeholder="Enter one serial code" autofocus>
                                <button type="button" wire:click="addSerialCode" class="btn-primary shrink-0 gap-1 px-3 py-2.5"><i data-lucide="plus" class="size-4"></i>Add</button>
                            </div>
                            @error('serialCodeInput')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @error('serialCodes')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @if(count($serialCodes))
                                <div class="mt-3">
                                    <div class="mb-1.5 flex items-center justify-between">
                                        <span class="text-xs font-semibold text-slate-500">Added serials</span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($serialCodes) }} total</span>
                                    </div>
                                    <ol class="grid max-h-32 grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-1.5 sm:grid-cols-3">
                                        @foreach($serialCodes as $index=>$code)
                                            <li wire:key="serial-code-{{ $index }}" class="flex min-w-0 items-center gap-1 rounded-lg bg-white px-2 py-1 shadow-sm">
                                                <span class="shrink-0 text-[10px] font-semibold text-slate-400">{{ $index + 1 }}.</span>
                                                <code class="min-w-0 flex-1 truncate text-xs" title="{{ $prefix }}{{ $code }}">{{ $prefix }}{{ $code }}</code>
                                                <button type="button" wire:click="removeSerialCode({{ $index }})" class="grid size-5 shrink-0 place-items-center rounded text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $prefix }}{{ $code }}"><i data-lucide="x" class="size-3"></i></button>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </div>
                    @elseif($action==='reseller_takeout')
                        @include('livewire.partials.reseller-autocomplete')
                        @include('livewire.partials.product-autocomplete')
                        <div>
                            <div class="mb-1.5 flex items-center justify-between"><label class="label mb-0">Serial numbers</label>@if($productId)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($takeoutSerialIds) }} selected</span>@endif</div>
                            @if(!$productId)<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">Choose a product first.</div>
                            @elseif($selectedProductSerials->isEmpty())<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">No serial numbers available.</div>
                            @else<div class="grid max-h-32 grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-1.5 sm:grid-cols-3">@foreach($selectedProductSerials as $serial)<label wire:key="takeout-serial-{{ $serial->id }}" class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg bg-white px-2 py-1 shadow-sm hover:bg-brand-50"><input wire:model="takeoutSerialIds" type="checkbox" value="{{ $serial->id }}" class="size-3.5 shrink-0 rounded border-slate-300 text-brand-600"><span class="min-w-0 truncate font-mono text-xs" title="{{ $serial->serial }}">{{ $serial->serial }}</span></label>@endforeach</div>@endif
                            @error('takeoutSerialIds')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @elseif($action==='wholesaler_return')
                        @include('livewire.partials.supplier-autocomplete')
                        @include('livewire.partials.product-autocomplete')
                        <div>
                            <div class="mb-1.5 flex items-center justify-between"><label class="label mb-0">Serial numbers</label>@if($productId)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($supplierReturnSerialIds) }} selected</span>@endif</div>
                            @if(!$productId)<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">Choose a product first.</div>
                            @elseif($selectedProductSerials->isEmpty())<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">No serial numbers available.</div>
                            @else<div class="grid max-h-32 grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-1.5 sm:grid-cols-3">@foreach($selectedProductSerials as $serial)<label wire:key="supplier-return-serial-{{ $serial->id }}" class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg bg-white px-2 py-1 shadow-sm hover:bg-brand-50"><input wire:model="supplierReturnSerialIds" type="checkbox" value="{{ $serial->id }}" class="size-3.5 shrink-0 rounded border-slate-300 text-brand-600"><span class="min-w-0 truncate font-mono text-xs" title="{{ $serial->serial }}">{{ $serial->serial }}</span></label>@endforeach</div>@endif
                            @error('supplierReturnSerialIds')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @elseif($action==='supplier_restock')
                        @include('livewire.partials.supplier-autocomplete')
                        @include('livewire.partials.product-autocomplete')
                        <div>
                            <div class="mb-1.5 flex items-center justify-between"><label class="label mb-0">Serials returned to supplier</label>@if($productId)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($supplierRestockSerialIds) }} selected</span>@endif</div>
                            @if(!$supplierId)<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">Choose the supplier first.</div>
                            @elseif(!$productId)<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">Choose a product to see its returned serials.</div>
                            @elseif($selectedProductSerials->isEmpty())<div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">No serials for this supplier are waiting to return to stock.</div>
                            @else<div class="grid max-h-32 grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-1.5 sm:grid-cols-3">@foreach($selectedProductSerials as $serial)<label wire:key="supplier-restock-serial-{{ $serial->id }}" class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-lg bg-white px-2 py-1 shadow-sm hover:bg-brand-50"><input wire:model="supplierRestockSerialIds" type="checkbox" value="{{ $serial->id }}" class="size-3.5 shrink-0 rounded border-slate-300 text-brand-600"><span class="min-w-0 truncate font-mono text-xs" title="{{ $serial->serial }}">{{ $serial->serial }}</span></label>@endforeach</div>@endif
                            @error('supplierRestockSerialIds')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <div><label class="label">Order number</label><div class="flex gap-2"><input wire:model="customerReturnOrderNumber" class="input" placeholder="e.g. ORD-260620-ABC123" autofocus><button class="btn-primary shrink-0 px-3 py-2 text-xs">Search</button></div>@error('customerReturnOrderNumber')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @if($returnMessage)<div class="rounded-xl bg-brand-50 px-3 py-2 text-sm font-medium text-brand-700">{{ $returnMessage }}</div>@endif
                        @if($customerReturnOrder)
                            <div class="rounded-xl bg-slate-50 p-3 text-sm"><div class="flex justify-between gap-2"><span><b>{{ $customerReturnOrder->order_number }}</b><small class="block text-slate-500">{{ $customerReturnOrder->customer_name?:'Walk-in' }} · {{ $customerReturnOrder->created_at->format('d M Y') }}</small></span><b>KES {{ number_format($customerReturnOrder->total,2) }}</b></div></div>
                            <div><label class="label">Products on this order</label><div class="max-h-64 space-y-2 overflow-y-auto">@forelse($customerReturnOrder->items as $item)<div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3"><div class="min-w-0"><b class="block truncate text-sm">{{ $item->name_snapshot }}</b><small class="block truncate text-slate-500">Serial: {{ $item->serial_snapshot?:$item->serial?->serial?:'Not recorded' }}</small></div>@if($item->serial && $item->serial->status==='sold')<button type="button" wire:click="returnOrderItem({{ $item->id }})" wire:confirm="Return this product to available stock?" class="btn-primary shrink-0 px-3 py-2 text-xs">Return to stock</button>@elseif($item->serial && $item->serial->status==='in_stock')<span class="shrink-0 rounded-full bg-brand-50 px-2 py-1 text-xs font-semibold text-brand-700">Returned</span>@else<span class="shrink-0 text-xs text-slate-400">Unavailable</span>@endif</div>@empty<div class="rounded-xl border border-dashed p-5 text-center text-sm text-slate-500">No products found on this order.</div>@endforelse</div></div>
                        @endif
                    @endif
                    @if($action!=='stock_intake')<div><label class="label">Notes <span class="normal-case text-slate-400">(optional)</span></label><textarea wire:model="notes" class="input min-h-20"></textarea></div>@endif
                </div>
                <div class="mt-7 flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="closeAction" class="btn-muted px-3 py-2 text-xs">{{ $action==='customer_return'?'Close':'Cancel' }}</button>@if($action!=='customer_return')<button class="btn-primary px-3 py-2 text-xs">{{ $action==='supplier_restock'?'Add back to stock':'Save record' }}</button>@endif</div>
            </form>
        </div>
    @endif
</div>
