export interface Dream {
  id: string;
  userId: string;
  content: string;
  audioUrl?: string;
  recordedAt: string;
  createdAt: string;
  updatedAt: string;
  analysis?: DreamAnalysis;
  tags: string[];
  isPrivate: boolean;
}

export interface DreamAnalysis {
  id: string;
  dreamId: string;
  summary: string;
  emotions: Emotion[];
  symbols: Symbol[];
  themes: Theme[];
  probabilityMap: ProbabilityMap;
  cautions: string[];
  confidence: number;
  analyzedAt: string;
}

export interface Emotion {
  name: string;
  intensity: number; // 0-1
  color: string;
}

export interface Symbol {
  name: string;
  meaning: string;
  frequency: number;
  category: string;
}

export interface Theme {
  name: string;
  description: string;
  prevalence: number; // 0-1
  category: ThemeCategory;
}

export enum ThemeCategory {
  MYSTICAL = 'mystical',
  EMOTIONAL = 'emotional',
  ADVENTURE = 'adventure',
  PEACEFUL = 'peaceful',
  FEAR = 'fear',
  RELATIONSHIP = 'relationship',
  WORK = 'work',
  FAMILY = 'family',
}

export interface ProbabilityMap {
  [key: string]: number; // 0-1 probability scores
}

export interface DreamCreateInput {
  content: string;
  audioUrl?: string;
  tags?: string[];
  isPrivate?: boolean;
}

export interface DreamUpdateInput {
  content?: string;
  tags?: string[];
  isPrivate?: boolean;
}

export interface DreamFilters {
  startDate?: string;
  endDate?: string;
  themes?: ThemeCategory[];
  hasAnalysis?: boolean;
  tags?: string[];
  searchText?: string;
}

export interface DreamListResponse {
  dreams: Dream[];
  totalCount: number;
  hasMore: boolean;
  nextCursor?: string;
}