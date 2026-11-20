import type { JSX } from "@solidjs/web";
import garmentTee from "../../assets/garments/garment-tee.svg";
import style from "../../styles/components/landing/Hero.module.css";

export function Hero(): JSX.Element {
  return (
    <section id={style.hero} aria-labelledby={style.heroTitle}>
      <div id={style.heroMedia} aria-hidden="true">
        <img src={garmentTee} alt="" width="216" height="300" />
      </div>
      <div id={style.heroInner}>
        <div id={style.heroCopy}>
          <p id={style.heroEyebrow}>SS26 / Kinetic series</p>
          <h1 id={style.heroTitle}>Earn your edge.</h1>
          <p id={style.heroBody}>
            Training essentials engineered for the work between the highlights.
            Built in Manila for the gym, the road, and the court.
          </p>
          <div id={style.heroActions}>
            <a id={style.heroPrimary} href="/shop">
              Shop the drop
            </a>
            <a id={style.heroSecondary} href="/shop?category=training">
              Explore training <span aria-hidden="true">→</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  );
}
