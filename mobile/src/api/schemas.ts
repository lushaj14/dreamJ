import { z } from 'zod';

// Common schemas
export const TimestampSchema = z.string().datetime();

export const PaginationSchema = z.object({
  page: z.number().min(1),
  limit: z.number().min(1).max(100),
  totalCount: z.number(),
  hasMore: z.boolean(),
  nextCursor: z.string().optional(),
});

// User schemas
export const UserSchema = z.object({
  id: z.string(),
  email: z.string().email(),
  name: z.string(),
  avatar: z.string().url().optional(),
  createdAt: TimestampSchema,
  updatedAt: TimestampSchema,
});

// Dream schemas
export const EmotionSchema = z.object({
  name: z.string(),
  intensity: z.number().min(0).max(1),
  color: z.string(),
});

export const SymbolSchema = z.object({
  name: z.string(),
  meaning: z.string(),
  frequency: z.number().min(0),
  category: z.string(),
});

export const ThemeSchema = z.object({
  name: z.string(),
  description: z.string(),
  prevalence: z.number().min(0).max(1),
  category: z.enum(['mystical', 'emotional', 'adventure', 'peaceful', 'fear', 'relationship', 'work', 'family']),
});

export const DreamAnalysisSchema = z.object({
  id: z.string(),
  dreamId: z.string(),
  summary: z.string(),
  emotions: z.array(EmotionSchema),
  symbols: z.array(SymbolSchema),
  themes: z.array(ThemeSchema),
  probabilityMap: z.record(z.number().min(0).max(1)),
  cautions: z.array(z.string()),
  confidence: z.number().min(0).max(1),
  analyzedAt: TimestampSchema,
});

export const DreamSchema = z.object({
  id: z.string(),
  userId: z.string(),
  content: z.string(),
  audioUrl: z.string().url().optional(),
  recordedAt: TimestampSchema,
  createdAt: TimestampSchema,
  updatedAt: TimestampSchema,
  analysis: DreamAnalysisSchema.optional(),
  tags: z.array(z.string()),
  isPrivate: z.boolean(),
});

export const DreamCreateInputSchema = z.object({
  content: z.string().min(10, 'Rüya en az 10 karakter olmalı').max(5000, 'Rüya en fazla 5000 karakter olabilir'),
  audioUrl: z.string().url().optional(),
  tags: z.array(z.string()).optional(),
  isPrivate: z.boolean().optional(),
});

export const DreamUpdateInputSchema = z.object({
  content: z.string().min(10).max(5000).optional(),
  tags: z.array(z.string()).optional(),
  isPrivate: z.boolean().optional(),
});

export const DreamFiltersSchema = z.object({
  startDate: z.string().date().optional(),
  endDate: z.string().date().optional(),
  themes: z.array(z.string()).optional(),
  hasAnalysis: z.boolean().optional(),
  tags: z.array(z.string()).optional(),
  searchText: z.string().optional(),
  page: z.number().min(1).optional(),
  limit: z.number().min(1).max(100).optional(),
});

export const DreamListResponseSchema = z.object({
  dreams: z.array(DreamSchema),
  pagination: PaginationSchema,
});

// Community schemas
export const CommunityPostSchema = z.object({
  id: z.string(),
  userId: z.string(),
  content: z.string(),
  isAnonymous: z.boolean(),
  dreamThemes: z.array(z.string()),
  likesCount: z.number(),
  commentsCount: z.number(),
  isLiked: z.boolean(),
  createdAt: TimestampSchema,
  user: UserSchema.pick({ id: true, name: true, avatar: true }).optional(),
});

export const CommunityFeedResponseSchema = z.object({
  posts: z.array(CommunityPostSchema),
  pagination: PaginationSchema,
});

// Insights schemas
export const InsightMetricSchema = z.object({
  label: z.string(),
  value: z.number(),
  change: z.number().optional(),
  color: z.string().optional(),
});

export const ThemeAnalysisSchema = z.object({
  theme: z.string(),
  frequency: z.number(),
  trend: z.enum(['up', 'down', 'stable']),
  description: z.string(),
});

export const InsightReportSchema = z.object({
  id: z.string(),
  userId: z.string(),
  type: z.enum(['monthly', 'yearly']),
  period: z.string(),
  totalDreams: z.number(),
  metrics: z.array(InsightMetricSchema),
  themeAnalysis: z.array(ThemeAnalysisSchema),
  topSymbols: z.array(SymbolSchema),
  emotionTrends: z.array(EmotionSchema),
  generatedAt: TimestampSchema,
});

// Auth schemas
export const LoginInputSchema = z.object({
  email: z.string().email(),
  password: z.string().min(6),
});

export const RegisterInputSchema = z.object({
  name: z.string().min(2),
  email: z.string().email(),
  password: z.string().min(6),
});

export const AuthResponseSchema = z.object({
  user: UserSchema,
  token: z.string(),
  expiresAt: TimestampSchema,
});

// API Response wrapper
export const ApiResponseSchema = <T extends z.ZodType>(dataSchema: T) =>
  z.object({
    success: z.boolean(),
    data: dataSchema.optional(),
    message: z.string().optional(),
    errors: z.array(z.string()).optional(),
  });

// Error response schema
export const ApiErrorSchema = z.object({
  success: z.literal(false),
  message: z.string(),
  errors: z.array(z.string()).optional(),
  code: z.string().optional(),
});

// Export types
export type User = z.infer<typeof UserSchema>;
export type Dream = z.infer<typeof DreamSchema>;
export type DreamAnalysis = z.infer<typeof DreamAnalysisSchema>;
export type DreamCreateInput = z.infer<typeof DreamCreateInputSchema>;
export type DreamUpdateInput = z.infer<typeof DreamUpdateInputSchema>;
export type DreamFilters = z.infer<typeof DreamFiltersSchema>;
export type DreamListResponse = z.infer<typeof DreamListResponseSchema>;
export type CommunityPost = z.infer<typeof CommunityPostSchema>;
export type CommunityFeedResponse = z.infer<typeof CommunityFeedResponseSchema>;
export type InsightReport = z.infer<typeof InsightReportSchema>;
export type LoginInput = z.infer<typeof LoginInputSchema>;
export type RegisterInput = z.infer<typeof RegisterInputSchema>;
export type AuthResponse = z.infer<typeof AuthResponseSchema>;
export type ApiResponse<T> = z.infer<ReturnType<typeof ApiResponseSchema<z.ZodType<T>>>>;
export type ApiError = z.infer<typeof ApiErrorSchema>;