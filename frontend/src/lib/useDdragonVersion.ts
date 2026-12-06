import { useEffect, useState } from "react";
import { cachedVersion, latestVersion } from "./ddragon";

/** Latest Data Dragon version; starts with the cached one and updates once fetched. */
export function useDdragonVersion(): string {
  const [version, setVersion] = useState(cachedVersion);
  useEffect(() => {
    let active = true;
    latestVersion().then((latest) => {
      if (active) setVersion(latest);
    });
    return () => {
      active = false;
    };
  }, []);
  return version;
}
