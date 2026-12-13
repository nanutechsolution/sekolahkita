import os, re, glob

root = os.path.join(os.path.dirname(__file__), '..')

# 1) Add foundation() relation to tenant models that only have school()
models = ['AcademicYear','SchoolClass','Subject','Teacher','TuitionSetting','Invoice','Payment','Grade','Attendance','ScheduleEntry','StudentConsent','StudentHistory']
for m in models:
    p = os.path.join(root, 'app', 'Models', m + '.php')
    s = open(p).read()
    if 'function foundation()' not in s:
        s = s.replace(
            "    public function school(): BelongsTo\n    {\n        return $this->belongsTo(School::class);\n    }",
            "    public function foundation(): BelongsTo\n    {\n        return $this->belongsTo(Foundation::class);\n    }\n\n    public function school(): BelongsTo\n    {\n        return $this->belongsTo(School::class);\n    }")
        open(p, 'w').write(s)

# 2) Replace numeric FK TextInputs with relationship Selects in resources
for p in glob.glob(os.path.join(root, 'app', 'Filament', 'Resources', '*', '*Resource.php')):
    s = open(p).read()
    orig = s
    # foundation_id -> relationship select (required or not, keep required if generated required)
    chain = r"(?:\s*->(?:numeric|required)\(\))*"
    s = re.sub(
        r"TextInput::make\('foundation_id'\)" + chain,
        "Select::make('foundation_id')->relationship('foundation', 'name')",
        s)
    s = re.sub(
        r"TextInput::make\('class_id'\)" + chain,
        "Select::make('class_id')->relationship('schoolClass', 'name')",
        s)
    if s != orig:
        open(p, 'w').write(s)
        print('patched', os.path.basename(p))

# 3) TeacherResource/SchoolClassResource homeroom etc may need fine tuning later.
print('done')
