import type { JSX } from "@solidjs/web";
import style from "../../styles/components/landing/AnnouncementBar.module.css";

export function AnnouncementBar(): JSX.Element {
  return (
    <div id={style.announcementBar} role="region" aria-label="Announcement">
      <div id={style.announcementInner}>
        <p id={style.announcementMessage}>
          <span id={style.announcementShort}>Free delivery over ₱3,000</span>
          <span id={style.announcementRegular}>
            Free Metro Manila delivery over ₱3,000
            <span id={style.announcementExtra}> · 30-day returns</span>
          </span>
        </p>
      </div>
    </div>
  );
}
