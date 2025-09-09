import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:fluttertoast/fluttertoast.dart';
import '../../../../providers/dream_provider.dart';
import '../widgets/dream_title_field.dart';
import '../widgets/dream_content_field.dart';
import '../widgets/mood_selector.dart';
import '../widgets/tag_input_widget.dart';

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
      appBar: _buildAppBar(),
      body: Consumer<DreamProvider>(
        builder: (context, dreamProvider, child) {
          return Stack(
            children: [
              _buildForm(dreamProvider),
              if (dreamProvider.isLoading) _buildLoadingOverlay(),
            ],
          );
        },
      ),
    );
  }
  
  AppBar _buildAppBar() {
    return AppBar(
      title: const Text('Yeni Rüya'),
      actions: [
        IconButton(
          icon: const Icon(Icons.calendar_today),
          onPressed: _selectDate,
          tooltip: 'Tarih Seç',
        ),
      ],
    );
  }
  
  Widget _buildForm(DreamProvider dreamProvider) {
    return SingleChildScrollView(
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
              _buildDateCard(),
              const SizedBox(height: 16),
              
              DreamTitleField(controller: _titleController),
              const SizedBox(height: 16),
              
              DreamContentField(controller: _contentController),
              const SizedBox(height: 16),
              
              MoodSelector(
                selectedMood: _selectedMood,
                onChanged: (value) => setState(() => _selectedMood = value),
              ),
              const SizedBox(height: 16),
              
              TagInputWidget(
                controller: _tagController,
                tags: _tags,
                onAddTag: (tag) => setState(() => _tags.add(tag)),
                onRemoveTag: (tag) => setState(() => _tags.remove(tag)),
              ),
              const SizedBox(height: 16),
              
              _buildPublicCheckbox(),
              const SizedBox(height: 24),
              
              if (dreamProvider.errorMessage != null)
                _buildErrorMessage(dreamProvider.errorMessage!),
              
              _buildActionButtons(dreamProvider),
            ],
          ),
        ),
      ),
    );
  }
  
  Widget _buildDateCard() {
    return Card(
      child: ListTile(
        leading: const Icon(Icons.calendar_today, color: Color(0xFF8B7FDF)),
        title: const Text('Rüya Tarihi'),
        subtitle: Text(
          '${_dreamDate.day}/${_dreamDate.month}/${_dreamDate.year}',
          style: const TextStyle(fontSize: 14),
        ),
        onTap: _selectDate,
      ),
    );
  }
  
  Widget _buildPublicCheckbox() {
    return CheckboxListTile(
      value: _isPublic,
      onChanged: (value) => setState(() => _isPublic = value ?? false),
      title: const Text('Topluluğa Paylaş'),
      subtitle: const Text(
        'Rüyanızı anonim olarak topluluk ile paylaşın',
        style: TextStyle(fontSize: 12),
      ),
      controlAffinity: ListTileControlAffinity.leading,
      contentPadding: EdgeInsets.zero,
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
  
  Widget _buildLoadingOverlay() {
    return Container(
      color: Colors.black.withAlpha(77),
      child: const Center(
        child: CircularProgressIndicator(),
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
      setState(() => _dreamDate = picked);
    }
  }
  
  Future<void> _saveDream({bool analyze = false}) async {
    if (_formKey.currentState!.validate()) {
      final dreamProvider = context.read<DreamProvider>();
      
      dreamProvider.clearError();
      
      final dream = await dreamProvider.createDream(
        title: _titleController.text.trim(),
        content: _contentController.text.trim(),
        mood: _selectedMood?.split(' ').first,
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
          final analysisStarted = await dreamProvider.analyzeDream(dream.id);
          
          if (analysisStarted) {
            Fluttertoast.showToast(
              msg: "Analiz başlatıldı",
              toastLength: Toast.LENGTH_SHORT,
              gravity: ToastGravity.BOTTOM,
            );
          }
        }
        
        if (mounted) {
          Navigator.pop(context, dream);
        }
      }
    }
  }
}