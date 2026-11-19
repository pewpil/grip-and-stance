import { For } from "solid-js";
import chevronIcon from "../../assets/icons/icon-chevron-down.svg";
import searchIcon from "../../assets/icons/icon-search.svg";
import type { Category } from "../../lib/shop/types";
import style from "../../styles/components/shop/FilterBar.module.css";

export type SortOption = "featured" | "price-asc" | "price-desc";

export type FilterBarProps = {
  query: string;
  category: string;
  sort: SortOption;
  categories: readonly Category[];
  onQuery: (value: string) => void;
  onCategory: (slug: string) => void;
  onSort: (value: SortOption) => void;
};

export function FilterBar(props: FilterBarProps) {
  return (
    <section id={style.filterBar} aria-label="Filter products">
      <div id={style.filterControls}>
        <div id={style.searchWrap}>
          <img src={searchIcon} alt="" width="18" height="18" />
          <label id={style.visuallyHidden} for={style.searchInput}>
            Search products
          </label>
          <input
            id={style.searchInput}
            type="search"
            value={props.query}
            placeholder="Search products"
            autocomplete="off"
            onInput={(event) => props.onQuery(event.currentTarget.value)}
          />
        </div>

        <div id={style.chips} role="group" aria-label="Filter by category">
          <button
            class={{
              [style.chip]: true,
              [style.chipSelected]: props.category === "all",
            }}
            type="button"
            aria-pressed={props.category === "all" ? "true" : "false"}
            onClick={() => props.onCategory("all")}
          >
            All
          </button>
          <For each={props.categories}>
            {(category) => (
              <button
                class={{
                  [style.chip]: true,
                  [style.chipSelected]: props.category === category.slug,
                }}
                type="button"
                aria-pressed={
                  props.category === category.slug ? "true" : "false"
                }
                onClick={() => props.onCategory(category.slug)}
              >
                {category.name}
              </button>
            )}
          </For>
        </div>

        <div id={style.sortWrap}>
          <label id={style.sortLabel} for={style.sortSelect}>
            Sort
          </label>
          <select
            id={style.sortSelect}
            value={props.sort}
            onChange={(event) =>
              props.onSort(event.currentTarget.value as SortOption)
            }
          >
            <option value="featured">Featured</option>
            <option value="price-asc">Price low–high</option>
            <option value="price-desc">Price high–low</option>
          </select>
          <img src={chevronIcon} alt="" width="16" height="16" />
        </div>
      </div>
    </section>
  );
}
