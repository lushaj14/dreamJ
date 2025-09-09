import 'package:get_it/get_it.dart';

// Domain
import '../../domain/repositories/auth_repository.dart';
import '../../domain/repositories/dream_repository.dart';
import '../../domain/usecases/auth/login_usecase.dart';
import '../../domain/usecases/auth/register_usecase.dart';
import '../../domain/usecases/auth/logout_usecase.dart';
import '../../domain/usecases/dream/create_dream_usecase.dart';
import '../../domain/usecases/dream/get_dreams_usecase.dart';

// Data
import '../../data/datasources/api_service.dart';
import '../../data/datasources/auth_service.dart';
import '../../data/datasources/dream_service.dart';
import '../../data/repositories/auth_repository_impl.dart';
import '../../data/repositories/dream_repository_impl.dart';

// Presentation
import '../../providers/auth_provider.dart';
import '../../providers/dream_provider.dart';
import '../../providers/dream_provider_with_pagination.dart';
import '../../providers/theme_provider.dart';

final sl = GetIt.instance;

Future<void> init() async {
  // Core Services
  sl.registerLazySingleton(() => ApiService());
  
  // Data Sources
  sl.registerLazySingleton(() => AuthService());
  sl.registerLazySingleton(() => DreamService());
  
  // Repositories
  sl.registerLazySingleton<AuthRepository>(
    () => AuthRepositoryImpl(sl()),
  );
  
  sl.registerLazySingleton<DreamRepository>(
    () => DreamRepositoryImpl(sl()),
  );
  
  // Use Cases - Auth
  sl.registerLazySingleton(() => LoginUseCase(sl()));
  sl.registerLazySingleton(() => RegisterUseCase(sl()));
  sl.registerLazySingleton(() => LogoutUseCase(sl()));
  
  // Use Cases - Dream
  sl.registerLazySingleton(() => CreateDreamUseCase(sl()));
  sl.registerLazySingleton(() => GetDreamsUseCase(sl()));
  
  // Providers
  sl.registerFactory(() => AuthProvider());
  // Alias strategy: DreamProviderWithPagination as DreamProvider for backward compatibility
  sl.registerFactory<DreamProvider>(() => DreamProviderWithPagination());
  sl.registerFactory(() => DreamProviderWithPagination());
  sl.registerFactory(() => ThemeProvider());
}

// Helper function to reset all instances (useful for testing)
Future<void> reset() async {
  await sl.reset();
  await init();
}