import { cleanup, render, screen } from "@solidjs/testing-library";
import { afterEach, describe, expect, it, vi } from "vitest";

import { Footer } from "./Footer";

/** jsdom has no MediaQueryList; the footer only needs a settled desktop match. */
function stubMatchMedia(): void {
  vi.stubGlobal(
    "matchMedia",
    (query: string): MediaQueryList =>
      ({
        matches: true,
        media: query,
        onchange: null,
        addEventListener: () => {},
        removeEventListener: () => {},
        addListener: () => {},
        removeListener: () => {},
        dispatchEvent: () => false,
      }) as MediaQueryList,
  );
}

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

describe("Footer", () => {
  it("renders the sample note outside the contact rows", () => {
    stubMatchMedia();

    render(() => <Footer />);

    const notes: HTMLElement[] = screen.getAllByText(
      "Sample details are placeholders.",
    );
    expect(notes.length).toBeGreaterThan(0);
    for (const note of notes) {
      expect(note.closest("ul")).toBeNull();
    }

    expect(
      screen.getByText("hello@gripandstance.ph").closest("ul"),
    ).not.toBeNull();
  });
});
