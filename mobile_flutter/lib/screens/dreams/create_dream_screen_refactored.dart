import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import '../../providers/dream_provider.dart';
import 'widgets/dream_form_widget.dart';
import 'widgets/tag_selector_widget.dart';
import 'widgets/dream_date_selector.dart';

class CreateDreamScreenRefactored extends StatefulWidget {
  const CreateDreamScreenRefactored({super.key});

  @override
  State<CreateDreamScreenRefactored> createState() => _CreateDreamScreenRefactoredState();
}

class _CreateDreamScreenRefactoredState extends State<CreateDreamScreenRefactored> {
  final _formKey = GlobalKey<FormState>();
  final _titleController = TextEditingController();
  final _contentController = TextEditingController();
  final _tagController = TextEditingController();
  
  String? _selectedMood;
  final List<String> _tags = [];
  bool _isPublic = false;
  DateTime _dreamDate = DateTime.now();
  
  final List<String> _moods = [
    'Mutlu 😊',
    'Üzgün 😢',
    'Korkmuş 😨',
    'Şaşkın 😲',
    'Huzurlu 😌',
    'Endişeli 😟',
    'Heyecanlı 🤩',
    'Karışık 🤔',
  ];
  
  @override
  void dispose() {
    _titleController.dispose();
    _contentController.dispose();
    _tagController.dispose();
    super.dispose();
  }
  
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Yeni Rüya'),
        actions: [
          IconButton(
            icon: const Icon(Icons.calendar_today),
            onPressed: _selectDate,
            tooltip: 'Tarih Seç',
          ),
        ],
      ),
      body: Consumer<DreamProvider>(
        builder: (context, dreamProvider, child) {
          return Stack(
            children: [
              SingleChildScrollView(
                padding: EdgeInsets.symmetric(
                  horizontal: MediaQuery.of(context).size.width > 600 
                    ? MediaQuery.of(context).size.width * 0.2 
                    : 16.0,
                  vertical: 16.0,
                ),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 800),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Date Selector Widget
                      DreamDateSelector(
                        dreamDate: _dreamDate,
                        onDateTap: _selectDate,
                      ),
                      const SizedBox(height: 16),
                      
                      // Dream Form Widget
                      DreamFormWidget(
                        formKey: _formKey,
                        titleController: _titleController,
                        contentController: _contentController,
                        selectedMood: _selectedMood,
                        moods: _moods,
                        onMoodChanged: (mood) {
                          setState(() {
                            _selectedMood = mood;
                          });
                        },
                        isPublic: _isPublic,
                        onPublicChanged: (value) {
                          setState(() {
                            _isPublic = value ?? false;
                          });
                        },
                      ),
                      const SizedBox(height: 16),
                      
                      // Tag Selector Widget
                      TagSelectorWidget(
                        tagController: _tagController,
                        tags: _tags,
                        onAddTag: (tag) {
                          setState(() {
                            if (!_tags.contains(tag)) {
                              _tags.add(tag);
                            }
                          });
                        },
                        onRemoveTag: (tag) {
                          setState(() {
                            _tags.remove(tag);
                          });
                        },
                      ),
                      const SizedBox(height: 24),
                      
                      // Error Message
                      if (dreamProvider.errorMessage != null)
                        _buildErrorMessage(dreamProvider.errorMessage!),
                      
                      // Action Buttons
                      _buildActionButtons(dreamProvider),
                    ],
                  ),
                ),
              ),
              
              // Loading Overlay
              if (dreamProvider.isLoading)
                Container(
                  color: Colors.black.withAlpha(77),
                  child: const Center(
                    child: CircularProgressIndicator(),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
  
  Widget _buildErrorMessage(String message) {
    return Container(
      padding: const EdgeInsets.all(12),
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.red.shade100.withAlpha(25),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.red.shade300.withAlpha(77)),
      ),
      child: Row(
        children: [
          const Icon(Icons.error_outline, color: Colors.red),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(color: Colors.red),
            ),
          ),
        ],
      ),
    );
  }
  
  Widget _buildActionButtons(DreamProvider dreamProvider) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Save Button
        ElevatedButton.icon(
          onPressed: dreamProvider.isLoading ? null : _saveDream,
          icon: dreamProvider.isLoading 
            ? const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                ),
              )
            : const Icon(Icons.save),
          label: Text(
            dreamProvider.isLoading ? 'Kaydediliyor...' : 'Rüyayı Kaydet'
          ),
          style: ElevatedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 16),
          ),
        ),
        const SizedBox(height: 16),
        
        // Save and Analyze Button
        OutlinedButton.icon(
          onPressed: dreamProvider.isLoading ? null : () => _saveDream(analyze: true),
          icon: const Icon(Icons.auto_awesome),
          label: const Text('Kaydet ve Analiz Et'),
          style: OutlinedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 16),
          ),
        ),
      ],
    );
  }
  
  Future<void> _selectDate() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _dreamDate,
      firstDate: DateTime(2000),
      lastDate: DateTime.now(),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.dark(
              primary: Color(0xFF8B7FDF),
              onPrimary: Colors.white,
              surface: Color(0xFF1A1A2E),
              onSurface: Colors.white,
            ),
          ),
          child: child!,
        );
      },
    );
    
    if (picked != null && picked != _dreamDate) {
      setState(() {
        _dreamDate = picked;
      });
    }
  }
  
  Future<void> _saveDream({bool analyze = false}) async {
    if (_formKey.currentState!.validate()) {
      final dreamProvider = context.read<DreamProvider>();
      
      // Clear previous error
      dreamProvider.clearError();
      
      // Save dream
      final dream = await dreamProvider.createDream(
        title: _titleController.text.trim(),
        content: _contentController.text.trim(),
        mood: _selectedMood?.split(' ').first, // Remove emoji
        tags: _tags,
        isPublic: _isPublic,
        dreamDate: _dreamDate,
      );
      
      if (dream != null) {
        Fluttertoast.showToast(
          msg: "Rüya başarıyla kaydedildi",
          toastLength: Toast.LENGTH_SHORT,
          gravity: ToastGravity.BOTTOM,
          backgroundColor: Colors.green,
        );
        
        if (analyze) {
          // Start analysis
          final analysisStarted = await dreamProvider.analyzeDream(dream.id);
          
          if (analysisStarted) {
            Fluttertoast.showToast(
              msg: "Analiz başlatıldı",
              toastLength: Toast.LENGTH_SHORT,
              gravity: ToastGravity.BOTTOM,
              backgroundColor: Colors.blue,
            );
          }
        }
        
        // Navigate back
        if (mounted) {
          Navigator.pop(context, dream);
        }
      }
    }
  }
}