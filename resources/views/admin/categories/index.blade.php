<x-layouts.admin
    title="Categories — Admin — Grip & Stance"
    description="Grip & Stance demo admin categories: review category assignments and add a category. Simulated demo data only."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    bottom-padding="pb-[260px]"
>
    {{-- 1440: list 680 + 30 gap + add 390 = 1100; below 1440 the add card stacks under the list --}}
    <div class="flex w-full flex-wrap items-start gap-y-10 min-[1440px]:flex-nowrap min-[1440px]:gap-x-[30px]">
        {{-- Category list: 680×620 at x300/y120 --}}
        <section
            class="relative h-[620px] w-[680px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
            aria-labelledby="categories-heading"
        >
            <h2
                id="categories-heading"
                class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink"
            >CATEGORIES</h2>

            <div class="absolute inset-x-0 top-[62px]">
                <table class="w-full table-fixed border-collapse font-mono uppercase">
                    <caption class="sr-only">Categories</caption>

                    <colgroup>
                        <col class="w-[420px]">
                        <col class="w-[100px]">
                        <col class="w-[160px]">
                    </colgroup>

                    <thead>
                        <tr class="h-8 bg-ink text-white">
                            <th scope="col" class="pl-4 pt-[10px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CATEGORY</th>
                            <th scope="col" class="pt-[10px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">PRODUCTS</th>
                            <th scope="col" class="pt-[10px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ACTIONS</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($categories as $category)
                            <tr class="h-20 {{ $loop->last ? '' : 'border-b border-ink/20' }}">
                                <th scope="row" class="pl-4 pt-7 text-left align-top font-display text-[15px] leading-[16px] tracking-[-0.04em] text-ink">
                                    {{ $category['name'] }}
                                </th>

                                <td class="pt-[30px] align-top text-[10px] leading-[15px] text-ink/60">
                                    {{ $category['product_count'] }}
                                </td>

                                <td class="pt-[30px] align-top text-[8px] leading-[12px] tracking-[0.02em] text-ink/65">
                                    {{-- Writes are a later wiring pass: both actions are inert and disabled. --}}
                                    <span class="underline underline-offset-1">
                                        <button
                                            type="button"
                                            disabled
                                            aria-label="Edit {{ $category['name'] }}"
                                            class="cursor-not-allowed underline"
                                        >EDIT</button><span aria-hidden="true"> / </span><button
                                            type="button"
                                            disabled
                                            aria-label="Delete {{ $category['name'] }}"
                                            class="cursor-not-allowed underline"
                                        >DELETE</button>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="absolute left-4 top-[450px] w-[648px] max-w-[calc(100%_-_32px)] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                CATEGORIES WITH ASSIGNED PRODUCTS CANNOT BE DELETED. REASSIGN PRODUCTS FIRST.
            </p>
        </section>

        {{-- Add category: 390×440 at x1010/y120 --}}
        <section
            class="relative h-[440px] w-[390px] max-w-full bg-white shadow-[inset_0_0_0_2px_#000]"
            aria-labelledby="add-category-heading"
        >
            <h2
                id="add-category-heading"
                class="absolute left-5 top-5 font-display text-[20px] uppercase leading-[22px] tracking-[-0.04em] text-ink"
            >ADD CATEGORY</h2>

            <form
                class="absolute left-5 top-[76px] w-[350px] max-w-[calc(100%_-_40px)]"
                onsubmit="return false"
            >
                <label
                    for="category-name"
                    class="block font-mono text-[9px] font-bold uppercase leading-[13px] tracking-[0.1em] text-ink"
                >CATEGORY NAME <span aria-hidden="true">*</span></label>

                <input
                    id="category-name"
                    type="text"
                    name="name"
                    required
                    autocomplete="off"
                    class="mt-[7px] h-[52px] w-full border-2 border-ink bg-white pb-2 pl-[10px] pr-3 font-mono text-[10px] uppercase tracking-[0.02em] text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >

                {{-- Writes are a later wiring pass: the button is inert. --}}
                <button
                    type="button"
                    class="mt-9 flex h-[52px] w-full items-center justify-center rounded-full border-2 border-ink bg-ink font-mono text-[11px] font-bold uppercase tracking-[0.02em] text-white transition-colors duration-200 hover:bg-white hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >ADD CATEGORY&nbsp;&nbsp;+</button>
            </form>

            <p class="absolute left-5 top-[270px] w-[350px] max-w-[calc(100%_-_40px)] font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
                NAMES ARE REQUIRED AND MUST BE UNIQUE, IGNORING CASE.
            </p>
        </section>
    </div>
</x-layouts.admin>
