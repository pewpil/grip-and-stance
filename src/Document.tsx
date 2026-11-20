import type { ParentProps } from 'solid-js';
import type { JSX } from '@solidjs/web';
import { HydrationScript } from '@solidjs/web';

export default function Document(props: ParentProps): JSX.Element {
  return (
    <html lang="en">
      <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta
          name="description"
          content="Performance sportswear for the gym, the road, and the court. Built in Manila."
        />
        <title>Grip &amp; Stance</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous" />
        <link
          rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        />
        <HydrationScript />
      </head>
      <body>{props.children}</body>
    </html>
  );
}
