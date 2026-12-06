import axios from "axios";
import type { Account, MatchInfo, MatchSummary, Status, TimelineInfo } from "./types";

// Base URL of the API (api/ in this repository), e.g. "/api/" or "http://127.0.0.1:8000/api/".
const client = axios.create({ baseURL: import.meta.env.VITE_API_URL || "/api/" });

export async function getStatus(): Promise<Status> {
  return (await client.get<Status>("status")).data;
}

export async function getAccount(riotId: string, region: string): Promise<Account | null> {
  const { data } = await client.get<Account[]>(`account/${encodeURIComponent(riotId)}/region/${region}`);
  return data[0] ?? null;
}

export async function getMatches(puuid: string): Promise<MatchSummary[]> {
  return (await client.get<MatchSummary[]>(`matchs/${puuid}`)).data;
}

export async function getMatch(matchId: string, puuid: string): Promise<MatchInfo | null> {
  const { data } = await client.get<{ matchJson: MatchInfo }[]>(`match/${matchId}/account/${puuid}`);
  return data[0]?.matchJson ?? null;
}

export async function getTimeline(matchId: string): Promise<TimelineInfo> {
  return (await client.get<{ matchJson: TimelineInfo }>(`match/timeline/${matchId}`)).data.matchJson;
}

/** User-facing message (French, like the rest of the UI) for a failed request. */
export function errorMessage(error: unknown, notFound: string): string {
  const status = axios.isAxiosError(error) ? error.response?.status : undefined;
  if (status === 404) return notFound;
  if (status === 429) return "Trop de requêtes : réessaie dans une minute.";
  if (status === 502) return "L’API de Riot ne répond pas (clé expirée ou limite atteinte). Réessaie plus tard.";
  return "Impossible de joindre le serveur. Réessaie plus tard.";
}
