<x-layouts.admin
    title="Customers — Admin — Grip & Stance"
    description="Grip & Stance demo admin customers: derived from checkout emails with order counts and completed value. Simulated demo data only."
    :page-title="$pageTitle"
    :meta="$meta"
    :active-nav="$activeNav"
    :logout-bottom="71"
    bottom-padding="pb-[252px]"
>
    {{-- Customer table: 1100×560 at x300/y120 (5 rows of 100 + 20 blank) --}}
    <div
        class="h-[560px] w-full overflow-x-auto bg-white shadow-[inset_0_0_0_2px_#000] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
        tabindex="0"
        role="region"
        aria-label="Customers table"
    >
        <table class="w-full min-w-[1100px] table-fixed border-collapse font-mono uppercase">
            <caption class="sr-only">Customers</caption>

            <colgroup>
                <col class="w-[220px]">
                <col class="w-[220px]">
                <col class="w-[170px]">
                <col class="w-[110px]">
                <col class="w-[180px]">
                <col class="w-[200px]">
            </colgroup>

            <thead>
                <tr class="h-10 bg-ink text-white">
                    <th scope="col" class="h-10 pl-4 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CUSTOMER</th>
                    <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">EMAIL</th>
                    <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">CONTACT</th>
                    <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">ORDERS</th>
                    <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">COMPLETED VALUE</th>
                    <th scope="col" class="h-10 pt-[14px] text-left align-top text-[8px] font-bold leading-[12px] tracking-[0.04em]">LATEST ORDER</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($customers as $customer)
                    <tr class="h-[100px] {{ $loop->last ? '' : 'border-b border-ink/20' }}">
                        <th scope="row" class="pl-4 pt-[42px] text-left align-top font-display text-[14px] leading-[15px] tracking-[-0.04em] text-ink">
                            {{ $customer['name'] }}
                        </th>

                        <td class="pt-[42px] align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                            {{ $customer['email'] }}
                        </td>

                        <td class="pt-[42px] align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                            {{ $customer['contact'] }}
                        </td>

                        <td class="pt-[42px] align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                            {{ $customer['order_count'] }}
                        </td>

                        <td class="pt-[42px] align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                            {{ $customer['completed_value'] }}
                        </td>

                        <td class="pt-[42px] align-top text-[9px] leading-[13px] tracking-[0.02em] text-ink">
                            {{ $customer['latest_order'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Pagination row: 1180×64 at page y680; showing label left, pager right --}}
    <nav aria-label="Customers pagination" class="relative h-16 w-full">
        <p class="absolute left-0 top-5 font-mono text-[9px] uppercase leading-[13px] tracking-[0.02em] text-ink/60">
            {{ $showingLabel }}
        </p>

        <div class="absolute right-2 top-1 flex flex-wrap items-center gap-2">
            @if ($currentPage > 1)
                <a
                    href="{{ route('admin.customers.index', ['page' => $currentPage - 1]) }}"
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                ><span aria-hidden="true">←</span> PREV</a>
            @else
                <button
                    type="button"
                    disabled
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink opacity-40"
                ><span aria-hidden="true">←</span> PREV</button>
            @endif

            @for ($page = 1; $page <= $lastPage; $page++)
                <a
                    href="{{ route('admin.customers.index', ['page' => $page]) }}"
                    @if ($page === $currentPage) aria-current="page" @endif
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 border-ink font-mono text-[9px] font-bold tracking-[0.02em] transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink {{ $page === $currentPage ? 'bg-ink text-white' : 'bg-white text-ink hover:bg-ink hover:text-white' }}"
                >{{ $page }}</a>
            @endfor

            @if ($currentPage < $lastPage)
                <a
                    href="{{ route('admin.customers.index', ['page' => $currentPage + 1]) }}"
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink transition-colors duration-200 hover:bg-ink hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >NEXT <span aria-hidden="true">→</span></a>
            @else
                <button
                    type="button"
                    disabled
                    class="flex h-11 w-[90px] shrink-0 items-center justify-center rounded-full border-2 border-ink bg-white font-mono text-[9px] font-bold uppercase tracking-[0.02em] text-ink opacity-40"
                >NEXT <span aria-hidden="true">→</span></button>
            @endif
        </div>
    </nav>

    {{-- Note: 1180×44 frame at page y744 with the text at x300/y752 --}}
    <div class="relative h-11 w-full">
        <p class="absolute left-0 top-2 w-full font-mono text-[9px] uppercase leading-[1.5] tracking-[0.02em] text-ink/60">
            CUSTOMERS ARE DERIVED FROM CHECKOUT EMAILS. LATEST SUBMITTED NAME AND CONTACT ARE USED FOR REPEAT EMAILS.
        </p>
    </div>
</x-layouts.admin>
