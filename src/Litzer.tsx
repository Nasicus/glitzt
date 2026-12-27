import { FC, useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { getServerBaseUrl } from "./urlUtils.ts";
import { Separator } from "./Separator.tsx";
import s from "./Litzer.module.css";

const fallbackImageId = "litz1.gif";

export const Litzer: FC<{
  name?: string;
  prefix?: string;
  imageId?: string;
}> = ({ name = "🤦", prefix, imageId }) => {
  const navigate = useNavigate();
  const [isPicking, setIsPicking] = useState(false);
  // Swapping `<img src>` mid-animation freezes the old GIF until the new one is
  // decoded, so the old one stays visible until the next is loaded. The very
  // first GIF has nothing to replace and renders progressively.
  const [loadedImageId, setLoadedImageId] = useState<string>();
  const visibleImageId = loadedImageId ?? imageId;
  const litzMessage = getMessage();

  useEffect(() => {
    if (imageId) return;

    // index.php already picked and preloads a litz for the first paint.
    const preloaded = window.__INITIAL_LITZ__;
    window.__INITIAL_LITZ__ = undefined;
    if (preloaded) {
      showImage(preloaded);
    } else {
      showRandomImage();
    }
  }, [imageId]);

  useEffect(() => {
    if (!imageId) return;
    const preloader = new Image();
    preloader.onload = () => setLoadedImageId(imageId);
    preloader.onerror = () => showImage(fallbackImageId);
    preloader.src = litzUrl(imageId);
    return () => {
      preloader.onload = preloader.onerror = null;
    };
  }, [imageId]);

  return (
    <div className={s.host}>
      <h1>{litzMessage}</h1>
      <div className={s.imageWrapper}>
        {visibleImageId && (
          <img
            className={s.image}
            src={litzUrl(visibleImageId)}
            alt={litzMessage}
            width={480}
            height={270}
          />
        )}
      </div>
      <br />
      <div className={s.links}>
        <button
          className={s.button}
          disabled={isPicking}
          onClick={showRandomImage}
        >
          Es anders Bild
        </button>
        <Separator />
        <Link to="/würg">Würg neui Litz Bilder ine</Link>
      </div>
    </div>
  );

  function getMessage() {
    if (name === "🤦" || name === "👩") {
      return `S'hät wieder ${name === "👩" ? "eini" : "eine"} glitzt!`;
    }

    if (name === "mich") {
      return "Mich häts glitzt!";
    }

    const article = prefix === "👩" ? "D'" : prefix || "Dä ";
    return `${startWithUpper(article)}${startWithUpper(name)} häts glitzt!`;
  }

  async function showRandomImage() {
    setIsPicking(true);
    try {
      const response = await fetch(
        `${getServerBaseUrl()}/server/random-litz.php`,
      );
      showImage(await response.json());
    } catch (err) {
      console.error("Failed to pick a litz:", err);
      showImage(fallbackImageId);
    }
    setIsPicking(false);
  }

  function showImage(newImageId: string) {
    if (newImageId === imageId) return;

    const segments = prefix ? [prefix, name, newImageId] : [name, newImageId];
    navigate(`/${segments.map(encodeURIComponent).join("/")}`, {
      replace: !imageId,
    });
  }
};

function litzUrl(imageId: string) {
  return `${getServerBaseUrl()}/assets/litzes/${imageId}`;
}

function startWithUpper(value: string) {
  return value.charAt(0).toUpperCase() + value.slice(1);
}
