/**
 * Presentation helper for cart issues.
 *
 * A line can produce more than one server issue (for example an inactive
 * product with zero stock reports both `inactive` and `out-of-stock`). Keep
 * the most specific unavailable reason per line, plus any price change, so the
 * bag and checkout do not repeat the same problem.
 */
import type { CartIssue, CartIssueKind } from "./contract";

const primaryPriority: Record<Exclude<CartIssueKind, "price-change">, number> = {
  missing: 0,
  inactive: 1,
  "out-of-stock": 2,
  "insufficient-stock": 3,
};

export function dedupeCartIssues(
  issues: readonly CartIssue[],
): CartIssue[] {
  const primary: Map<string, CartIssue> = new Map<string, CartIssue>();
  const priceChanges: Map<string, CartIssue> = new Map<string, CartIssue>();

  for (const issue of issues) {
    if (issue.kind === "price-change") {
      priceChanges.set(issue.productId, issue);
      continue;
    }

    const current: CartIssue | undefined = primary.get(issue.productId);
    if (
      current === undefined ||
      primaryPriority[issue.kind] <
        primaryPriority[current.kind as Exclude<CartIssueKind, "price-change">]
    ) {
      primary.set(issue.productId, issue);
    }
  }

  const keep: Set<CartIssue> = new Set<CartIssue>([
    ...primary.values(),
    ...priceChanges.values(),
  ]);

  return issues.filter((issue) => keep.has(issue));
}
