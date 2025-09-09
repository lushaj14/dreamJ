import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import '../../providers/dream_provider.dart';

class CreateDreamScreen extends StatefulWidget {
  const CreateDreamScreen({super.key});

  @override
  State<CreateDreamScreen> createState() => _CreateDreamScreenState();
}

class _CreateDreamScreenState extends State<CreateDreamScreen> {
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
                child: Form(
                  key: _formKey,
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 800),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                      // Date Display
                      Card(
                        child: ListTile(
                          leading: const Icon(Icons.calendar_today, color: Color(0xFF8B7FDF)),
                          title: const Text('Rüya Tarihi'),
                          subtitle: Text(
                            '${_dreamDate.day}/${_dreamDate.month}/${_dreamDate.year}',
                            style: const TextStyle(fontSize: 14),
                          ),
                          onTap: _selectDate,
                        ),
                      ),
                      const SizedBox(height: 16),
                      
                      // Title Field
                      TextFormField(
                        controller: _titleController,
                        decoration: const InputDecoration(
                          labelText: 'Rüya Başlığı',
                          hintText: 'Rüyanıza kısa bir başlık verin',
                          prefixIcon: Icon(Icons.title),
                          border: OutlineInputBorder(),
                        ),
                        validator: (value) {
                          if (value == null || value.isEmpty) {
                            return 'Lütfen bir başlık girin';
                          }
                          if (value.length < 3) {
                            return 'Başlık en az 3 karakter olmalıdır';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 16),
                      
                      // Content Field
                      TextFormField(
                        controller: _contentController,
                        decoration: const InputDecoration(
                          labelText: 'Rüya İçeriği',
                          hintText: 'Rüyanızı detaylı bir şekilde anlatın...',
                          prefixIcon: Icon(Icons.notes),
                          border: OutlineInputBorder(),
                          alignLabelWithHint: true,
                        ),
                        maxLines: MediaQuery.of(context).size.height > 800 ? 10 : 8,
                        minLines: MediaQuery.of(context).size.height > 800 ? 6 : 5,
                        validator: (value) {
                          if (value == null || value.isEmpty) {
                            return 'Lütfen rüyanızı yazın';
                          }
                          if (value.length < 20) {
                            return 'Rüya içeriği en az 20 karakter olmalıdır';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 16),
                      
                      // Mood Selector
                      DropdownButtonFormField<String>(
                        initialValue: _selectedMood,
                        decoration: const InputDecoration(
                          labelText: 'Rüya Hissi',
                          prefixIcon: Icon(Icons.mood),
                          border: OutlineInputBorder(),
                        ),
                        items: _moods.map((mood) {
                          return DropdownMenuItem(
                            value: mood,
                            child: Text(mood),
                          );
                        }).toList(),
                        onChanged: (value) {
                          setState(() {
                            _selectedMood = value;
                          });
                        },
                        hint: const Text('Rüyanız nasıl hissettirdi?'),
                      ),
                      const SizedBox(height: 16),
                      
                      // Tags Input
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: TextFormField(
                                  controller: _tagController,
                                  decoration: const InputDecoration(
                                    labelText: 'Etiketler',
                                    hintText: 'Etiket ekle (Enter ile)',
                                    prefixIcon: Icon(Icons.tag),
                                    border: OutlineInputBorder(),
                                  ),
                                  onFieldSubmitted: (value) {
                                    if (value.trim().isNotEmpty) {
                                      setState(() {
                                        _tags.add(value.trim());
                                        _tagController.clear();
                                      });
                                    }
                                  },
                                ),
                              ),
                              const SizedBox(width: 8),
                              IconButton(
                                icon: const Icon(Icons.add_circle),
                                color: const Color(0xFF8B7FDF),
                                onPressed: () {
                                  if (_tagController.text.trim().isNotEmpty) {
                                    setState(() {
                                      _tags.add(_tagController.text.trim());
                                      _tagController.clear();
                                    });
                                  }
                                },
                              ),
                            ],
                          ),
                          if (_tags.isNotEmpty) ...[
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 8,
                              runSpacing: 4,
                              children: _tags.map((tag) {
                                return Chip(
                                  label: Text(tag),
                                  deleteIcon: const Icon(Icons.close, size: 18),
                                  onDeleted: () {
                                    setState(() {
                                      _tags.remove(tag);
                                    });
                                  },
                                );
                              }).toList(),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 16),
                      
                      // Public Checkbox
                      CheckboxListTile(
                        value: _isPublic,
                        onChanged: (value) {
                          setState(() {
                            _isPublic = value ?? false;
                          });
                        },
                        title: const Text('Topluluğa Paylaş'),
                        subtitle: const Text(
                          'Rüyanızı anonim olarak topluluk ile paylaşın',
                          style: TextStyle(fontSize: 12),
                        ),
                        controlAffinity: ListTileControlAffinity.leading,
                        contentPadding: EdgeInsets.zero,
                      ),
                      const SizedBox(height: 24),
                      
                      // Error Message
                      if (dreamProvider.errorMessage != null)
                        Container(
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
                                  dreamProvider.errorMessage!,
                                  style: const TextStyle(color: Colors.red),
                                ),
                              ),
                            ],
                          ),
                        ),
                      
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
                    ),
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
  
  Future<void> _selectDate() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _dreamDate,
      firstDate: DateTime(2000),
      lastDate: DateTime.now(),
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
        );
        
        if (analyze) {
          // Start analysis
          final analysisStarted = await dreamProvider.analyzeDream(dream.id);
          
          if (analysisStarted) {
            Fluttertoast.showToast(
              msg: "Analiz başlatıldı",
              toastLength: Toast.LENGTH_SHORT,
              gravity: ToastGravity.BOTTOM,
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