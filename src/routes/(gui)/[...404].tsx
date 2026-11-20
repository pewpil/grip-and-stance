import type { RouteDefinition } from "@solidjs/router";
import { httpStatus } from "@solidjs/web";
import { EmptyState } from "../../components/shop/EmptyState";
import { StoreLayout } from "../../components/shop/StoreLayout";
import style from "../../styles/pages/(gui)/[...404].module.css";

export const route = {
  preload: () => httpStatus(404),
} satisfies RouteDefinition;

export default function NotFound() {
  return (
    <StoreLayout>
      <div id={style.notFoundPage}>
        <EmptyState
          icon="search"
          title="Page not found"
          body="That page does not exist. Browse the shop or head back to the start."
          actionLabel="Back to shop"
          actionHref="/shop"
        />
      </div>
    </StoreLayout>
  );
}
