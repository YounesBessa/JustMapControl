/** Seconds as m:ss, e.g. 1530 -> "25:30". */
export const formatDuration = (seconds: number) =>
  Math.floor(seconds / 60) + ":" + String(Math.floor(seconds % 60)).padStart(2, "0");

/** Timeline milliseconds as m:ss. */
export const formatTimestamp = (ms: number) => formatDuration(ms / 1000);

/** 12345 -> "12,3k" (French decimal comma). */
export const formatThousands = (value: number) =>
  value >= 1000 ? (value / 1000).toFixed(1).replace(".", ",") + "k" : String(value);

/** (kills + assists) / deaths, "Parfait" without deaths. */
export const kdaRatio = (kills: number, deaths: number, assists: number) =>
  deaths === 0 ? "Parfait" : ((kills + assists) / deaths).toFixed(2).replace(".", ",");
