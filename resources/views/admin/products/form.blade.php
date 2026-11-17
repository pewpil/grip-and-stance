<x-layouts.admin
    title="Add Product — Admin — Grip & Stance"
    description="Add a product to the Grip & Stance demo catalog. Simulated admin data only; saving is not wired yet."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    bottom-padding="pb-[180px]"
>
    {{-- Saving is a later wiring pass: the form is inert and the save control is a plain button. --}}
    <form
        class="min-h-[800px] w-full bg-white p-6 shadow-[inset_0_0_0_2px_#000]"
        onsubmit="return false"
    >
        <h2 class="font-display text-[24px] uppercase leading-[26px] tracking-[-0.04em] text-ink">
            PRODUCT INFORMATION
        </h2>

        {{-- Row 1: name 520 + category 500 (32 gap) --}}
        <div class="mt-[30px] flex flex-wrap gap-x-8 gap-y-5">
            <div class="w-[520px] max-w-full">
                <label
                    for="product-name"
                    class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                >PRODUCT NAME <span aria-hidden="true">*</span></label>

                <input
                    id="product-name"
                    type="text"
                    name="name"
                    required
                    autocomplete="off"
                    placeholder="E.G. GRIP RUNNER 01"
                    class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
            </div>

            <div class="w-[500px] max-w-full">
                <label
                    for="product-category"
                    class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                >CATEGORY <span aria-hidden="true">*</span></label>

                <div class="relative mt-[7px]">
                    <select
                        id="product-category"
                        name="category"
                        required
                        class="h-[52px] w-full appearance-none border-2 border-ink bg-white pb-2 pl-[10px] pr-10 font-mono text-[10px] uppercase tracking-[0.02em] text-ink has-[option[value='']:checked]:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="" disabled selected hidden>SELECT CATEGORY</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>

                    <span
                        class="pointer-events-none absolute right-4 top-4 flex h-[15px] w-3.5 items-center justify-center text-ink"
                        aria-hidden="true"
                    >
                        <svg width="8" height="5" viewBox="0 0 8 5" fill="none" aria-hidden="true" focusable="false">
                            <path d="M0 0H8L4 5Z" fill="currentColor" />
                        </svg>
                    </span>
                </div>
            </div>
        </div>

        {{-- Row 2: price 250 + stock 250 (24 gap) grouped, then status 500 (28 gap) --}}
        <div class="mt-5 flex flex-wrap items-start gap-x-7 gap-y-5">
            <div class="flex gap-x-6">
                <div class="w-[250px] max-w-full">
                    <label
                        for="product-price"
                        class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                    >PRICE <span aria-hidden="true">*</span></label>

                    <input
                        id="product-price"
                        type="number"
                        name="price"
                        required
                        min="0.01"
                        step="0.01"
                        placeholder="0.00"
                        class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink [appearance:textfield] placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                    >
                </div>

                <div class="w-[250px] max-w-full">
                    <label
                        for="product-stock"
                        class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                    >STOCK QUANTITY <span aria-hidden="true">*</span></label>

                    <input
                        id="product-stock"
                        type="number"
                        name="stock_quantity"
                        required
                        min="0"
                        step="1"
                        placeholder="0"
                        class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink [appearance:textfield] placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                    >
                </div>
            </div>

            <div class="w-[500px] max-w-full">
                <label
                    for="product-status"
                    class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                >STATUS</label>

                <div class="relative mt-[7px]">
                    <select
                        id="product-status"
                        name="status"
                        class="h-[52px] w-full appearance-none border-2 border-ink bg-white pb-2 pl-[10px] pr-10 font-mono text-[10px] uppercase tracking-[0.02em] text-ink has-[option[value='']:checked]:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="" disabled selected hidden>ACTIVE / INACTIVE</option>
                        @foreach ($statusOptions as $status)
                            <option value="{{ $status }}">{{ $status }}</option>
                        @endforeach
                    </select>

                    <span
                        class="pointer-events-none absolute right-4 top-4 flex h-[15px] w-3.5 items-center justify-center text-ink"
                        aria-hidden="true"
                    >
                        <svg width="8" height="5" viewBox="0 0 8 5" fill="none" aria-hidden="true" focusable="false">
                            <path d="M0 0H8L4 5Z" fill="currentColor" />
                        </svg>
                    </span>
                </div>
            </div>
        </div>

        {{-- Row 3: image field (flex) + preview tile 48 (12 gap at 1440) --}}
        <div class="mt-5 flex flex-wrap items-start gap-y-3">
            <div class="min-w-0 flex-1 basis-full min-[1440px]:basis-0">
                <label
                    for="product-image"
                    class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                >IMAGE URL OR REFERENCE (OPTIONAL)</label>

                <input
                    id="product-image"
                    type="text"
                    name="image_reference"
                    autocomplete="off"
                    placeholder="HTTPS://... OR ASSET REFERENCE"
                    class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
            </div>

            <div class="relative w-[60px] shrink-0 min-[1440px]:ml-3 min-[1440px]:mt-3">
                <div class="relative h-12 w-12 border-2 border-ink bg-white" aria-hidden="true">
                    {{-- Mini placeholder artwork: 6×6 sun at 13/11, 28×16 mountain at 10/22 within the 48×48 tile. --}}
                    <svg
                        class="pointer-events-none absolute -left-0.5 -top-0.5 h-12 w-12 text-ink"
                        viewBox="0 0 48 48"
                        fill="none"
                        aria-hidden="true"
                        focusable="false"
                    >
                        <circle cx="16" cy="14" r="3" fill="currentColor" />
                        <path d="M10 38 24 22 38 38Z" fill="currentColor" />
                    </svg>
                </div>

                <p
                    class="mt-1.5 w-[60px] whitespace-nowrap font-mono text-[7px] font-bold uppercase leading-[10px] tracking-[0.02em] text-ink/60 min-[1440px]:absolute min-[1440px]:left-0 min-[1440px]:top-[54px] min-[1440px]:mt-0"
                >PREVIEW</p>
            </div>
        </div>

        {{-- Description --}}
        <div class="mt-5">
            <label
                for="product-description"
                class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
            >DESCRIPTION (OPTIONAL)</label>

            <textarea
                id="product-description"
                name="description"
                placeholder="PRODUCT DESCRIPTION"
                class="mt-[7px] block h-[140px] w-full resize-none border-2 border-ink bg-white pb-2 pl-[10px] pr-3 pt-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink placeholder:text-ink/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            ></textarea>
        </div>

        {{-- Actions --}}
        <div class="mt-[44px] flex flex-wrap items-center gap-4">
            <button
                type="button"
                class="flex h-[52px] w-[240px] items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >SAVE PRODUCT&nbsp;&nbsp;→</button>

            <a
                href="{{ route('admin.products.index') }}"
                class="flex h-[52px] w-[180px] items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[10px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
            >CANCEL</a>
        </div>

        <p class="mt-7 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/60">
            * REQUIRED FIELDS. PRICE MUST BE GREATER THAN ZERO. STOCK MUST BE A WHOLE NUMBER OF ZERO OR MORE.
        </p>
    </form>
</x-layouts.admin>
