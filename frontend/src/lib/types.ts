// Shapes of the API responses (Riot match-v5 data cached by the API).

export type Status = { demo: boolean; demoPlayers: { riotId: string; region: string }[] };

export type Account = {
  puuid: string;
  name: string;
  region: string;
  profileIconId: number;
  summonerLevel: number;
};

export type MatchSummary = {
  idMatch: string;
  championName: string;
  champLevel: number;
  win: boolean;
  timePlayed: number;
  kills: number;
  deaths: number;
  assists: number;
  gameMode?: string;
};

export type Participant = {
  participantId?: number;
  puuid: string;
  summonerName: string;
  teamId: number;
  championName: string;
  champLevel: number;
  kills: number;
  deaths: number;
  assists: number;
  goldEarned: number;
  totalDamageDealt: number;
  totalDamageDealtToChampions?: number;
  totalMinionsKilled: number;
  neutralMinionsKilled?: number;
  summoner1Id: number;
  summoner2Id: number;
  win: boolean;
  item0: number;
  item1: number;
  item2: number;
  item3: number;
  item4: number;
  item5: number;
  item6: number;
};

type Objective = { first: boolean; kills: number };

export type Team = {
  teamId: number;
  win: boolean;
  objectives: Record<"baron" | "champion" | "dragon" | "tower", Objective> & Partial<Record<string, Objective>>;
};

export type MatchInfo = {
  gameDuration: number;
  gameStartTimestamp?: number;
  gameMode?: string;
  participants: Participant[];
  teams: Team[];
};

export type Position = { x: number; y: number };

export type TimelineEvent = {
  type: string;
  timestamp: number;
  killerId?: number;
  victimId?: number;
  assistingParticipantIds?: number[];
  killerTeamId?: number;
  teamId?: number;
  monsterType?: string;
  monsterSubType?: string;
  buildingType?: string;
  laneType?: string;
  position?: Position;
};

export type ParticipantFrame = { participantId: number; position: Position; level?: number; totalGold?: number };

export type Frame = {
  timestamp: number;
  events: TimelineEvent[];
  participantFrames?: Record<string, ParticipantFrame>;
};

export type TimelineInfo = { frames: Frame[] };
