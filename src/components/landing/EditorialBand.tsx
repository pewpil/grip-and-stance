import garmentHoodie from "../../assets/garments/garment-hoodie.svg";
import style from "../../styles/components/landing/EditorialBand.module.css";

export function EditorialBand() {
  return (
    <section id={style.editorial} aria-labelledby={style.editorialTitle}>
      <figure id={style.editorialMedia}>
        <img src={garmentHoodie} alt="" width="216" height="300" loading="lazy" />
        <figcaption>The kinetic standard · Media slot 720 × 520</figcaption>
      </figure>
      <div id={style.editorialCopy}>
        <p id={style.editorialEyebrow}>
          <span id={style.editorialRule} aria-hidden="true" />
          The kinetic standard
        </p>
        <h2 id={style.editorialTitle}>The work is the work.</h2>
        <p id={style.editorialBody}>
          No shortcuts. No noise. Just gear that keeps up with the sessions
          nobody sees.
        </p>
        <a id={style.editorialLink} href="/journal/the-kinetic-standard">
          Read the story <span aria-hidden="true">→</span>
        </a>
      </div>
    </section>
  );
}
