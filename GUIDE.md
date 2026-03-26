# Web-PPG Project Guide

## 1. Project Overview

### Project Name
**Web-PPG** - Web untuk Manajemen Arsip PPG Kediri Barat

### Purpose
Web-PPG is a comprehensive web-based archival management system for PPG (Pondok Pesantren) Kediri Barat. The system manages:

- **User & Role Management**: Multi-level user authentication with different roles and permissions
- **Content Management**: Articles, galleries, videos, documents, and announcements
- **Organizational Management**: Structure, duties, programs, and location management
- **Member Management (Generus)**: Comprehensive tracking of organization members across different levels
- **Educational Management**: Teacher management, PJP (Pembina Jaringan Pelaksana) coordination
- **Form Management**: Muslim community form responses and data collection
- **File & Document Storage**: Secure file uploads and document management

### Project Type
Full-stack web application using Laravel with Livewire for real-time interactions

### Target Users
- **Super Admin**: Complete system administration
- **Pembina**: Supervisors with read-only access to organizational data
- **Admin Bidang**: Department administrators managing members and forms
- **PJP Wilayah**: Regional coordinators managing generus data
- **Regular Users**: Access to public content and personal settings

---

## 2. Tech Stack

### Backend
| Technology | Version | Purpose |
|-----------|---------|---------|
| Laravel | 12.0 | Web framework |
| PHP | 8.2+ | Server-side language |
| Laravel Fortify | 1.30 | Authentication & 2FA |
| Livewire Volt | 1.7.0 | Full-stack components |
| Livewire Flux | 2.9.0 | Component library |
| Spatie Permission | 6.24 | Role & permission management |
| Maatwebsite Excel | 3.1 | Excel import/export |

### Frontend
| Technology | Version | Purpose |
|-----------|---------|---------|
| Tailwind CSS | 4.1.18 | Utility-first CSS framework |
| Vite | 7.0.4 | Frontend bundler |
| Alpine.js | (via Livewire) | Reactive frontend framework |
| Axios | 1.7.4 | HTTP client |
| TipTap | 3.17.1 | Rich text editor |

### Database
| Technology | Purpose |
|-----------|---------|
| MySQL/SQLite | Database management |
| Eloquent ORM | Database abstraction layer |

### Development Tools
| Tool | Purpose |
|------|---------|
| Composer | PHP package manager |
| npm | Node.js package manager |
| Pest | Testing framework |
| Laravel Pint | PHP code formatter |
| Laravel Sail | Docker development environment |
| Laravel Pail | Log monitoring |

---

## 3. Database Schema

### Core Tables

#### **users**
Stores user account information and authentication data.
```
id (primary key)
name (string)
email (unique string)
email_verified_at (nullable timestamp)
password (string)
scope_bidang (string) - Department scope for filtering
location_id (foreign key to locations)
pjp_level (string) - PJP level designation
two_factor_secret (nullable)
two_factor_recovery_codes (nullable)
remember_token (nullable)
created_at, updated_at
```

#### **roles** & **permissions**
Spatie Laravel Permission tables for role-based access control (RBAC).
- Super Admin: Full system access
- Pembina: Supervisory access
- Admin Bidang: Department management access
- PJP Wilayah: Regional coordinator access

#### **locations**
Organization locations/groups/villages.
```
id (primary key)
name (string)
description (nullable text)
created_at, updated_at
```

#### **generus** (Members)
Core member data for all levels of organization membership.
```
id (primary key)
name (string)
photo (nullable string)
birth_place (string)
birth_date (date)
gender (enum: 'Laki-laki', 'Perempuan')
level (enum: 'Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah', 'Mahasiswa')
caberawit_level (string) - Additional level classification
is_gun (boolean) - Gun (special group) indicator
is_tahfidz (boolean) - Tahfidz (Quran memorization) indicator
location_id (foreign key to locations)
whatsapp (string)
parent_name (string)
parent_phone (string)
origin_group (string)
current_address (longText)
living_with (enum: 'Ortu', 'Kost')
boarding_owner_whatsapp (nullable string)
university (string) - For Mahasiswa level
major (string) - For Mahasiswa level
semester (string) - For Mahasiswa level
current_group (string)
created_at, updated_at
```

#### **teachers**
Teacher/Educator information.
```
id (primary key)
name (string)
photo (nullable string)
birth_place (string)
birth_date (date)
whatsapp (string)
status (enum: 'MT', 'MS', 'Guru Bantu')
origin_group (nullable string)
location_id (foreign key to locations)
created_at, updated_at
```

#### **pjps** (Pembina Jaringan Pelaksana)
Regional coordinator information.
```
id (primary key)
name (string)
photo (nullable string)
status (enum: 'PJP Desa', 'PJP Kelompok')
birth_place (string)
birth_date (date)
whatsapp (string)
location_id (foreign key to locations)
created_at, updated_at
```

#### **aghnia_mudas**
Youth wealth/prosperity tracking.
```
id (primary key)
name (string)
description (nullable text)
created_at, updated_at
```

#### **youth_structures**
Youth organizational structures.
```
id (primary key)
name (string)
position (string)
location_id (foreign key to locations)
created_at, updated_at
```

#### **structures**
Organization hierarchical structures.
```
id (primary key)
name (string)
position (string)
description (nullable text)
created_at, updated_at
```

#### **programs**
Organization programs and initiatives.
```
id (primary key)
title (string)
description (longText)
start_date (date)
end_date (date)
location_id (foreign key to locations)
created_at, updated_at
```

#### **duties**
Organizational duties and responsibilities.
```
id (primary key)
name (string)
description (longText)
created_at, updated_at
```

#### **agendas**
Event scheduling and agenda management.
```
id (primary key)
title (string)
description (longText)
event_date (date)
event_time (time)
location (string)
created_at, updated_at
```

#### **articles**
News articles and blog posts.
```
id (primary key)
title (string)
slug (string, unique)
content (longText)
image_caption (nullable string)
image_path (nullable string)
published_at (nullable timestamp)
created_at, updated_at
```

#### **documents**
File storage and document management.
```
id (primary key)
title (string)
description (nullable text)
file_path (string)
file_type (string)
status (enum: 'draft', 'published')
created_at, updated_at
```

#### **videos**
Tutorial and educational videos.
```
id (primary key)
title (string)
description (nullable text)
video_url (string)
thumbnail_url (nullable string)
created_at, updated_at
```

#### **activity_videos**
Activity and event videos.
```
id (primary key)
title (string)
description (nullable text)
video_url (string)
thumbnail_url (nullable string)
created_at, updated_at
```

#### **galleries**
Image galleries for events and activities.
```
id (primary key)
title (string)
description (nullable text)
created_at, updated_at
```

#### **gallery_images**
Images within galleries.
```
id (primary key)
gallery_id (foreign key to galleries)
image_path (string)
caption (nullable text)
created_at, updated_at
```

#### **muslimun_forms**
Form templates for Muslim community surveys/questionnaires.
```
id (primary key)
title (string)
description (nullable text)
created_at, updated_at
```

#### **muslimun_questions**
Individual questions within forms.
```
id (primary key)
form_id (foreign key to muslimun_forms)
question_text (text)
question_type (enum: 'text', 'multiple_choice', 'rating')
order (integer)
created_at, updated_at
```

#### **muslimun_responses**
User responses to form questions.
```
id (primary key)
form_id (foreign key to muslimun_forms)
question_id (foreign key to muslimun_questions)
user_id (foreign key to users)
response_text (text)
created_at, updated_at
```

### Relationship Diagram

```
users (n) ---> (1) locations
users (n) ---> (m) roles (through model_has_roles)

generus (n) ---> (1) locations
teachers (n) ---> (1) locations
pjps (n) ---> (1) locations
youth_structures (n) ---> (1) locations
programs (n) ---> (1) locations

galleries (1) ---> (m) gallery_images

muslimun_forms (1) ---> (m) muslimun_questions
muslimun_questions (1) ---> (m) muslimun_responses
muslimun_responses (n) ---> (1) users
muslimun_responses (n) ---> (1) forms
```

---

## 4. API Endpoint List

### Authentication Routes (Fortify)
These are handled by Laravel Fortify and support standard auth flows:
- `POST /login` - User login
- `POST /logout` - User logout
- `POST /register` - User registration
- `POST /forgot-password` - Password reset
- `GET /two-factor-challenge` - 2FA verification

### Public Routes (Guest Access)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/` | Redirect to login |
| GET | `/home` | Dashboard/Landing page |
| GET | `/tentang` | About page |
| GET | `/lokasi` | Location information |
| GET | `/struktur` | Structure information |
| GET | `/tugas` | Duties information |
| GET | `/program` | Programs listing |
| GET | `/galeri` | Gallery |
| GET | `/activity` | Activities |
| GET | `/video` | Videos |
| GET | `/kelas` | Classes |
| GET | `/gun` | Special group (GUN) |
| GET | `/tahfidz` | Tahfidz program |
| GET | `/teacher` | Teacher listing |
| GET | `/pjp` | PJP information |
| GET | `/download` | Download page |
| GET | `/berita` | News listing |
| GET | `/berita/{slug}` | Single news article |
| GET | `/download-file/{id}` | Download specific document |

### Authenticated Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/dashboard` | Main dashboard |
| GET | `/panduan` | User guide |

### User Settings Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET/POST | `/settings/profile` | Edit profile |
| GET/POST | `/settings/password` | Change password |
| GET/POST | `/settings/appearance` | Appearance settings |
| GET/POST | `/settings/two-factor` | 2FA setup |

### Admin Routes (Super Admin Only)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/users` | User management |
| GET | `/admin/roles` | Role management |
| GET | `/admin/permissions` | Permission management |
| GET | `/admin/agendas` | Agenda management |
| GET | `/admin/artikel` | Article management |
| GET | `/admin/gallery-management` | Gallery management |
| GET | `/admin/files` | File management |
| GET | `/admin/video-kegiatan` | Activity video management |
| GET | `/admin/video-tutorial` | Tutorial video management |
| GET | `/admin/struktur` | Structure management |
| GET | `/admin/tugas` | Duty management |
| GET | `/admin/program` | Program management |
| GET | `/admin/lokasi` | Location management |
| GET | `/admin/generus` | Member (Generus) management |
| GET | `/admin/muslimun/manage` | Muslim form management |
| GET | `/admin/muslimun/data` | Muslim form responses |
| GET | `/pjps` | PJP management |

### Pembina Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/pembina/internal/struktur` | View structure (read-only) |
| GET | `/pembina/internal/tugas` | View duties (read-only) |
| GET | `/pembina/internal/program` | View programs (read-only) |
| GET | `/pembina/internal/lokasi` | View locations (read-only) |
| GET | `/pembina/generus` | View members (read-only) |
| GET | `/pembina/files` | View files (read-only) |
| GET | `/pembina/muslimun-data` | View form responses |

### Admin Bidang Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/structure` | View structure (read-only) |
| GET | `/internal/tugas` | View duties (read-only) |
| GET | `/internal/program` | View programs (read-only) |
| GET | `/internal/lokasi` | View locations (read-only) |
| GET | `/files` | File management |
| GET | `/generus` | View members |
| GET | `/teachers` | Teacher management |
| GET | `/aghnia-muda` | Aghnia Muda management |
| GET | `/kmm-structure` | Youth structure management |
| GET | `/muslimun/forms` | User form list |
| GET | `/muslimun/forms/{id}/fill` | Fill form |
| GET | `/muslimun/data` | View response data |

### PJP Wilayah Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/pjp/generus` | Manage PJP generus |

### Utility Routes
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/download-file/{id}` | Download document |

**Note:** All routing is done via Livewire Volt components for reactive UI. There is no dedicated REST API; interactions are handled through Livewire's AJAX mechanism.

---

## 5. Folder Structure

```
web-ppg/
├── app/
│   ├── Actions/                           # Business logic actions
│   │   └── Fortify/                       # Authentication actions
│   ├── Exports/                           # Excel export classes
│   │   ├── AghniaMudaExport.php
│   │   ├── GenerusExport.php
│   │   ├── MuslimunFormExport.php
│   │   ├── PjpExport.php
│   │   ├── TeacherExport.php
│   │   └── YouthStructureExport.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Controller.php              # Base controller
│   │   └── Middleware/
│   │       └── BlockGuestUser.php          # Custom middleware
│   ├── Livewire/                          # Reactive components
│   │   ├── Actions/                       # Reusable component actions
│   │   ├── AdminBidang/                   # Admin Bidang role components
│   │   │   ├── MuslimunData.php
│   │   │   └── generus/
│   │   ├── Content/                       # Content management components
│   │   ├── Pembina/                       # Pembina role components
│   │   ├── Roles/                         # Role management components
│   │   ├── SuperAdmin/                    # Super Admin role components
│   │   │   └── Muslimun/
│   │   └── Users/                         # User management components
│   ├── Models/                            # Eloquent models
│   │   ├── ActivityVideo.php
│   │   ├── Agenda.php
│   │   ├── AghniaMuda.php
│   │   ├── Article.php
│   │   ├── Document.php
│   │   ├── Duty.php
│   │   ├── Gallery.php
│   │   ├── GalleryImage.php
│   │   ├── Generus.php
│   │   ├── Location.php
│   │   ├── MuslimunForm.php
│   │   ├── MuslimunQuestion.php
│   │   ├── MuslimunResponse.php
│   │   ├── Pjp.php
│   │   ├── Program.php
│   │   ├── Structure.php
│   │   ├── Teacher.php
│   │   ├── User.php
│   │   ├── Video.php
│   │   └── YouthStructure.php
│   ├── Policies/
│   │   └── DocumentPolicy.php             # Authorization policies
│   └── Providers/
│       ├── AppServiceProvider.php
│       ├── FortifyServiceProvider.php
│       └── VoltServiceProvider.php
├── bootstrap/
│   ├── app.php                            # Application bootstrapping
│   ├── providers.php                      # Service provider bootstrapping
│   └── cache/
├── config/                                # Configuration files
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── fortify.php
│   ├── logging.php
│   ├── mail.php
│   ├── permission.php                    # Spatie permission config
│   ├── queue.php
│   ├── services.php
│   └── session.php
├── database/
│   ├── factories/
│   │   └── UserFactory.php               # Model factories for testing
│   ├── migrations/                        # Database migrations
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2025_09_02_075243_add_two_factor_columns_to_users_table.php
│   │   ├── 2025_12_21_110334_create_permission_tables.php
│   │   ├── 2025_12_23_075108_create_agendas_table.php
│   │   ├── 2025_12_23_104736_create_galleries_table.php
│   │   ├── 2025_12_23_104743_create_gallery_images_table.php
│   │   ├── 2025_12_27_130058_create_structures_table.php
│   │   ├── 2025_12_28_185128_create_videos_table.php
│   │   ├── 2025_12_29_031121_create_activity_videos_table.php
│   │   ├── 2025_12_29_035750_create_articles_table.php
│   │   ├── 2025_12_30_151658_create_programs_table.php
│   │   ├── 2025_12_31_010641_create_documents_table.php
│   │   ├── 2025_12_31_022833_create_duties_table.php
│   │   ├── 2025_12_31_044916_create_locations_table.php
│   │   ├── 2026_01_02_093537_change_status_column_in_documents_table.php
│   │   ├── 2026_01_03_052736_create_generuses_table.php
│   │   ├── 2026_01_05_031909_add_scopes_to_users_table.php
│   │   ├── 2026_01_05_062936_create_muslimun_forms_table.php
│   │   ├── 2026_01_05_063202_create_muslimun_questions_table.php
│   │   ├── 2026_01_05_100745_create_muslimun_responses_tables.php
│   │   ├── 2026_01_11_143000_add_mahasiswa_fields_to_generus_table.php
│   │   ├── 2026_01_16_065534_add_status_columns_to_generus_table.php
│   │   ├── 2026_01_27_125018_add_image_caption_to_articles_table.php
│   │   ├── 2026_01_29_102846_add_caberawit_level_to_generus_table.php
│   │   ├── 2026_02_04_064214_create_teachers_table.php
│   │   ├── 2026_02_04_082529_create_pjps_table.php
│   │   ├── 2026_02_04_092604_create_aghnia_mudas_table.php
│   │   └── 2026_02_04_121703_create_youth_structures_table.php
│   └── seeders/                           # Database seeders
├── public/
│   ├── build/                             # Compiled assets
│   ├── images/                            # Public images
│   ├── storage/                           # Public storage link
│   ├── hot                                # Vite hot reload
│   ├── index.php                          # Application entry point
│   └── robots.txt
├── resources/
│   ├── css/
│   │   └── app.css                        # Tailwind CSS entry
│   ├── js/
│   │   ├── app.js                         # Main JS application
│   │   └── calendarWidget.js              # Calendar functionality
│   └── views/
│       ├── livewire/                      # Livewire/Volt components
│       │   ├── admin-bidang/
│       │   ├── auth/
│       │   ├── guide/
│       │   ├── layout/
│       │   ├── pembina/
│       │   ├── pjp/
│       │   ├── profile/
│       │   ├── settings/
│       │   ├── super-admin/
│       │   └── view/
│       └── dashboard.blade.php
├── routes/
│   ├── web.php                            # Web application routes
│   └── console.php                        # Artisan commands
├── storage/
│   ├── app/                               # User file uploads
│   ├── framework/                         # Framework storage
│   └── logs/                              # Application logs
├── tests/
│   ├── Feature/                           # Feature tests
│   ├── Unit/                              # Unit tests
│   ├── Pest.php                           # Pest configuration
│   └── TestCase.php                       # Base test case
├── vendor/                                # Composer dependencies
├── .env.example                           # Environment example
├── artisan                                # Artisan CLI
├── CHANGELOG_MAHASISWA.md                 # Changelog for recent updates
├── composer.json                          # PHP dependencies
├── composer.lock                          # Locked PHP dependencies
├── package.json                           # Node.js dependencies
├── package-lock.json                      # Locked Node.js dependencies
├── phpunit.xml                            # PHPUnit configuration
├── README.md                              # Project README
├── vite.config.js                         # Vite configuration
└── GUIDE.md                               # This file
```

---

## 6. Coding Convention

### PHP & Laravel

#### Naming Conventions
- **Classes**: PascalCase (e.g., `UserManagement`, `GenerusModel`)
- **Methods**: camelCase (e.g., `getUserData()`, `saveGenerus()`)
- **Properties**: camelCase (e.g., `$generusData`, `$isActive`)
- **Constants**: UPPER_SNAKE_CASE (e.g., `MAX_UPLOAD_SIZE`)
- **Database Tables**: snake_case, plural (e.g., `generus`, `users`, `gallery_images`)
- **Database Columns**: snake_case (e.g., `birth_date`, `location_id`)
- **Foreign Keys**: {table}_id format (e.g., `location_id`, `user_id`)

#### Model Conventions
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Generus extends Model
{
    use HasFactory;

    protected $table = 'generus';

    protected $fillable = [
        'name',
        'birth_date',
        'location_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
```

#### Route Conventions
```php
// Use descriptive route names with dot notation for grouping
Route::prefix('admin')->group(function () {
    Route::get('users', UserManagement::class)->name('users.index');
    Route::get('roles', RoleManagement::class)->name('roles.index');
});

// RESTful conventions for CRUD operations
Route::resource('articles', ArticleController::class);
// Generates: articles.index, articles.create, articles.store, 
//            articles.show, articles.edit, articles.update, articles.destroy
```

#### Livewire/Volt Component Conventions
```php
<?php
namespace App\Livewire\SuperAdmin;

use Livewire\Component;
use Livewire\Attributes\Title;

#[Title('User Management')]
class UserManagement extends Component
{
    #[Validate('required|string')]
    public string $name = '';

    #[Validate('required|email|unique:users')]
    public string $email = '';

    public function saveUser()
    {
        $this->validate();
        // Implementation
    }

    public function render()
    {
        return view('livewire.super-admin.user-management');
    }
}
```

#### File Upload Conventions
- Store in `storage/app/public/` and create symbolic link to `public/storage`
- Organize by type: `documents/`, `images/`, `videos/`
- Use meaningful filenames with timestamps or slugs

### Frontend (Blade/JavaScript)

#### Blade Template Conventions
```blade
<!-- Use descriptive variable names -->
<div class="user-card">
    <h2>{{ $user->name }}</h2>
    <p>{{ $user->email }}</p>
</div>

<!-- Use component includes -->
@include('components.alert', ['message' => 'Success!'])

<!-- Use loops clearly -->
@foreach($users as $user)
    <div>{{ $user->name }}</div>
@endforeach
```

#### CSS/Tailwind Conventions
```
<!-- Use Tailwind utility classes -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <div class="p-4 bg-white rounded-lg shadow">
        Content
    </div>
</div>

<!-- Use responsive prefixes: sm:, md:, lg:, xl: -->
<button class="px-4 py-2 bg-blue-500 hover:bg-blue-600 rounded text-white">
    Click Me
</button>
```

#### JavaScript Conventions
```javascript
// Use const/let, avoid var
const userId = 123;
let message = 'Hello';

// Use arrow functions
const getUser = (id) => {
    return axios.get(`/users/${id}`);
};

// Use async/await for promises
async function loadUsers() {
    try {
        const response = await axios.get('/users');
        return response.data;
    } catch (error) {
        console.error('Failed to load users:', error);
    }
}
```

### Database Conventions

#### Migration Naming
```
YYYY_MM_DD_HHMMSS_action_table_name.php

Examples:
2026_02_04_064214_create_teachers_table.php
2026_01_05_062936_create_muslimun_forms_table.php
```

#### Data Types
- Dates: `date` column type for dates without time
- DateTimes: `dateTime` or `timestamp` for date + time
- Booleans: `boolean` type (stored as TINYINT in MySQL)
- Enums: Use `enum()` for fixed set of values
- Text: Use `text` for long content, `string` for short strings
- Foreign Keys: Always add constraints with `constrained()` and `onDelete()`

#### Key Validation
```php
// Always validate unique emails
$table->string('email')->unique();

// Always hash passwords
Hash::make($password);

// Always use nullable() for optional fields
$table->string('phone')->nullable();

// Always use soft deletes for important records
$table->softDeletes();
```

### Git & Version Control

#### Commit Message Format
```
[Feature|Fix|Refactor|Docs|Style|Test|Chore] - Brief description

- Detailed explanation of changes
- Related issue: #123

Examples:
[Feature] - Add Mahasiswa level to Generus management
[Fix] - Fix user email validation on registration
[Docs] - Update GUIDE.md with new API endpoints
```

#### Branch Naming
```
feature/user-management
fix/login-bug
refactor/api-routes
docs/database-schema
```

### Comment Style

#### PHP Comments
```php
/**
 * Comprehensive description of what this does.
 *
 * @param string $name User name
 * @param int $age User age
 * @return bool Success status
 */
public function createUser(string $name, int $age): bool
{
    // TODO: Add email validation
    // Implementation here
}
```

#### Inline Comments
```php
// Use for complex logic
$generusLevel = $generus->level; // Get current level for comparison

// Mark areas needing attention
// FIXME: This query is inefficient for large datasets
// HACK: Temporary workaround for permission issue
```

### Security Best Practices

- **Always validate user input**: Use Laravel's validation rules
- **Always hash passwords**: Use `Hash::make()`
- **Use CSRF protection**: Token required on all POST/PUT/DELETE
- **Implement rate limiting**: Prevent brute force attacks
- **Use role/permission checks**: Leverage Spatie permissions
- **Sanitize output**: Use `{{{ }}}` or `htmlspecialchars()` when needed
- **Secure file uploads**: Validate file types and sizes
- **Use environment variables**: Store secrets in `.env`

---

## 7. Roadmap

### Phase 1: Foundation (Completed ✅)
- [x] Core user authentication system with 2FA
- [x] Role-based access control (Super Admin, Pembina, Admin Bidang, PJP Wilayah)
- [x] Basic content management (articles, galleries, videos)
- [x] Document management with file uploads
- [x] Organization structure and profile management
- [x] Generus (member) basic management

### Phase 2: Enhanced Member Management (In Progress 🔄)
- [x] Multiple generus levels (Caberawit, Pra-Remaja, Remaja, Pra-Nikah, Mahasiswa)
- [x] Mahasiswa-specific fields (university, major, semester)
- [x] Teacher management system
- [x] PJP (regional coordinator) management
- [x] Youth structure and Aghnia Muda tracking
- [ ] Member certification tracking
- [ ] Member achievement badges
- [ ] Member history/audit trail

### Phase 3: Form & Survey System (Planned 📅)
- [x] Muslim community form template creation
- [x] Form response collection and management
- [ ] Advanced form analytics and reporting
- [ ] Conditional form questions based on answers
- [ ] Multi-language form support
- [ ] Form export to Excel/PDF

### Phase 4: Reporting & Analytics (Planned 📅)
- [ ] Comprehensive dashboard with KPIs
- [ ] Member statistics and trends
- [ ] Program effectiveness reports
- [ ] Form response analytics
- [ ] Export reports to multiple formats (PDF, Excel, CSV)
- [ ] Scheduled automated report generation
- [ ] Email report distribution

### Phase 5: Communication & Notifications (Planned 📅)
- [ ] WhatsApp integration for notifications
- [ ] Email notification system
- [ ] In-app notification center
- [ ] Announcement broadcasting
- [ ] Member-to-member messaging
- [ ] Event reminders

### Phase 6: Mobile Application (Planned 📅)
- [ ] Native mobile app for member access
- [ ] Push notifications
- [ ] Offline data sync
- [ ] Mobile-optimized forms
- [ ] Member dashboard

### Phase 7: Advanced Features (Future 🚀)
- [ ] AI-powered member recommendation system
- [ ] Automated member status progression
- [ ] Integration with external systems (school databases, etc.)
- [ ] Multi-language interface
- [ ] Advanced permission customization
- [ ] API for third-party integrations
- [ ] Real-time collaboration features
- [ ] Dark mode interface

### Phase 8: Performance & Infrastructure (Ongoing ⚡)
- [ ] Database query optimization
- [ ] Caching strategy implementation
- [ ] CDN integration for static assets
- [ ] Automated backup system
- [ ] Load balancing setup
- [ ] Monitoring and alerting system
- [ ] Performance monitoring dashboard
- [ ] Security hardening

### Priority Features (Next Sprint)
1. **Member Statistics Dashboard**: Real-time statistics for members by level, location, status
2. **Advanced Filtering**: Filter members by multiple criteria (level, location, status, tags)
3. **Batch Operations**: Bulk edit, bulk export for member data
4. **Audit Logging**: Track all changes to critical records
5. **Permission Customization**: Allow fine-grained permission management per role

### Known Issues & Technical Debt
- [ ] Optimize Generus queries (currently N+1 queries)
- [ ] Add comprehensive error handling in Livewire components
- [ ] Implement proper logging for debugging
- [ ] Add more unit and feature tests
- [ ] Refactor duplicate code in Livewire components
- [ ] Add API rate limiting
- [ ] Implement proper pagination for large datasets
- [ ] Add database indexing for performance

### Infrastructure Considerations
- **Hosting**: Consider managed hosting (AWS, DigitalOcean, Heroku)
- **Email Service**: Integrate SendGrid or similar for emails
- **File Storage**: Consider S3 for scalable file storage
- **Database Backup**: Implement daily automated backups
- **SSL Certificate**: Ensure HTTPS for production
- **Domain Setup**: Configure custom domain
- **Analytics**: Add Google Analytics or similar

---

## Getting Started

### Prerequisites
- PHP 8.2 or higher
- Composer
- Node.js & npm
- Database (MySQL/PostgreSQL/SQLite)

### Installation

```bash
# Clone the repository
git clone [repository-url]
cd web-ppg

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Setup database
php artisan migrate
php artisan db:seed  # Optional: seed test data

# Build frontend
npm run build
# Or for development with hot reload
npm run dev
```

### Running Locally

```bash
# Terminal 1: Start Laravel server
php artisan serve

# Terminal 2: Start Vite development server
npm run dev

# Terminal 3: Monitor queue jobs (optional)
php artisan queue:listen

# Access at http://localhost:8000
```

### Testing

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/AuthTest.php

# Run with coverage
php artisan test --coverage
```

---

## 8. Development Workflow

### Git Workflow
```bash
# Create feature branch
git checkout -b feature/your-feature-name

# Make changes and commit
git add .
git commit -m "[Feature] - Add your feature description"

# Push to remote
git push origin feature/your-feature-name

# Create Pull Request on GitHub/GitLab
# After review and approval, merge to main
```

### Development Commands
```bash
# Install dependencies
composer install && npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate
php artisan db:seed

# Build assets for production
npm run build

# Build assets for development (watch mode)
npm run dev

# Run tests
php artisan test

# Code formatting
./vendor/bin/pint

# Cache optimization
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Code Quality Checks
```bash
# Run PHPStan for static analysis
./vendor/bin/phpstan analyse

# Run Pint for code formatting
./vendor/bin/pint

# Run tests with coverage
php artisan test --coverage

# Check for security vulnerabilities
composer audit
```

---

## 9. Environment Setup

### Local Development Environment

#### Prerequisites
- **PHP 8.2+** with extensions: pdo, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo, curl
- **Composer** (PHP dependency manager)
- **Node.js 18+** with npm
- **Database**: MySQL 8.0+, PostgreSQL 13+, or SQLite 3.35+
- **Git** for version control

#### Windows Setup
```powershell
# Install PHP via Chocolatey
choco install php

# Install Composer
# Download from https://getcomposer.org/Composer-Setup.exe

# Install Node.js
choco install nodejs

# Install MySQL
choco install mysql
```

#### Linux Setup (Ubuntu/Debian)
```bash
# Update system
sudo apt update && sudo apt upgrade

# Install PHP and extensions
sudo apt install php8.2 php8.2-cli php8.2-fpm php8.2-mysql php8.2-xml php8.2-mbstring php8.2-curl php8.2-zip php8.2-bcmath

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# Install MySQL
sudo apt install mysql-server
```

### Environment Configuration

#### .env File Setup
```bash
# Copy environment template
cp .env.example .env

# Generate application key
php artisan key:generate
```

#### Essential .env Variables
```env
# Application
APP_NAME="Web-PPG"
APP_ENV=local
APP_KEY=base64:your-generated-key
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=web_ppg
DB_USERNAME=root
DB_PASSWORD=

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null

# Queue Configuration
QUEUE_CONNECTION=database

# File Storage
FILESYSTEM_DISK=public
```

### Database Setup
```bash
# Create database
mysql -u root -p
CREATE DATABASE web_ppg CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Run migrations
php artisan migrate

# Seed database (optional)
php artisan db:seed
```

### Permission Setup
```bash
# Set proper permissions for storage and bootstrap/cache
chmod -R 755 storage bootstrap/cache
chmod -R 775 storage/logs

# Create storage link
php artisan storage:link
```

---

## 10. Component Development Guidelines

### Livewire Component Structure

#### Creating New Components
```bash
# Create Livewire component
php artisan make:livewire ComponentName

# Or create Volt component
php artisan make:volt ComponentName
```

#### Component File Structure
```
app/Livewire/
├── ComponentName.php              # Component logic
└── component-name.blade.php       # Component view

resources/views/livewire/
└── component-name.blade.php       # Alternative view location
```

#### Component Template
```php
<?php
namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;

#[Title('Component Title')]
class ComponentName extends Component
{
    // Properties
    #[Validate('required|string|max:255')]
    public string $name = '';

    public bool $showModal = false;

    // Computed properties
    public function getFilteredDataProperty()
    {
        return collect($this->data)->filter(/* logic */);
    }

    // Lifecycle hooks
    public function mount()
    {
        // Initialize component
        $this->loadData();
    }

    // Actions
    public function save()
    {
        $this->validate();

        // Save logic
        $this->resetForm();
        $this->dispatch('data-saved');
    }

    public function delete($id)
    {
        // Delete logic
        $this->dispatch('data-deleted');
    }

    // Helper methods
    private function loadData()
    {
        // Load data logic
    }

    private function resetForm()
    {
        $this->name = '';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.component-name');
    }
}
```

#### Volt Component Template
```blade
<?php

use App\Models\User;
use Livewire\Volt\Component;

new class extends Component {
    public string $search = '';

    public function with(): array
    {
        return [
            'users' => User::where('name', 'like', "%{$this->search}%")->get(),
        ];
    }
}; ?>

<div>
    <input wire:model.live="search" type="text" placeholder="Search users...">

    <ul>
        @foreach($users as $user)
            <li>{{ $user->name }}</li>
        @endforeach
    </ul>
</div>
```

### Blade Template Guidelines

#### Component Structure
```blade
<div>
    {{-- Header Section --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Page Title</h1>
        <p class="text-gray-600">Page description</p>
    </div>

    {{-- Action Buttons --}}
    <div class="mb-6 flex justify-between items-center">
        <div>
            {{-- Filters/Search --}}
        </div>
        <div>
            <button wire:click="create" class="btn-primary">Add New</button>
        </div>
    </div>

    {{-- Content --}}
    <div class="bg-white rounded-lg shadow">
        {{-- Table/List content --}}
    </div>

    {{-- Modals --}}
    @if($showModal)
        @include('components.modal', ['title' => 'Modal Title'])
    @endif

    {{-- Scripts --}}
    @push('scripts')
    <script>
        // Component-specific JavaScript
    </script>
    @endpush
</div>
```

#### Form Handling
```blade
<form wire:submit="save" class="space-y-6">
    <div>
        <label class="form-label">Name</label>
        <input wire:model="name" type="text" class="form-input">
        @error('name') <span class="text-red-500">{{ $message }}</span> @enderror
    </div>

    <div class="flex justify-end space-x-3">
        <button type="button" wire:click="cancel" class="btn-secondary">Cancel</button>
        <button type="submit" class="btn-primary">Save</button>
    </div>
</form>
```

### Role-Based Component Access

#### Permission Checks
```php
// In component
public function mount()
{
    abort_unless(auth()->user()->can('manage-users'), 403);
}

// In Blade template
@can('manage-users')
    <button>Edit User</button>
@endcan

@role('super-admin')
    <div>Super Admin Content</div>
@endrole
```

---

## 11. Database Optimization

### Indexing Strategy

#### Essential Indexes
```php
// In migrations
$table->index(['location_id', 'level']); // Compound index for filtering
$table->index('email'); // Unique constraint already creates index
$table->index(['created_at']); // For date-based queries
$table->index(['status', 'created_at']); // For status filtering
```

#### Index Recommendations
```sql
-- Add to existing tables if not present
CREATE INDEX idx_generus_location_level ON generus (location_id, level);
CREATE INDEX idx_generus_created_at ON generus (created_at);
CREATE INDEX idx_articles_published_at ON articles (published_at);
CREATE INDEX idx_documents_status ON documents (status);
CREATE INDEX idx_muslimun_responses_form_question ON muslimun_responses (form_id, question_id);
```

### Query Optimization

#### Eager Loading
```php
// Bad - N+1 queries
$generus = Generus::all();
foreach ($generus as $member) {
    echo $member->location->name; // Separate query for each
}

// Good - Eager loading
$generus = Generus::with('location')->get();
foreach ($generus as $member) {
    echo $member->location->name; // No additional queries
}
```

#### Select Specific Columns
```php
// Bad - Select all columns
$users = User::all();

// Good - Select only needed columns
$users = User::select('id', 'name', 'email')->get();
```

#### Chunking for Large Datasets
```php
// Process large datasets in chunks
Generus::chunk(100, function ($generus) {
    foreach ($generus as $member) {
        // Process member
    }
});
```

### Database Configuration

#### MySQL Optimization
```ini
# my.cnf
[mysqld]
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
max_connections = 200
query_cache_size = 256M
query_cache_type = ON
```

#### Connection Pooling
```php
// In config/database.php
'mysql' => [
    'options' => [
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ],
    'pool_size' => 10,
],
```

---

## 12. Performance Optimization

### Caching Strategies

#### Model Caching
```php
// Cache frequently accessed data
Cache::remember('locations', 3600, function () {
    return Location::all();
});

// Cache user permissions
Cache::tags(['permissions'])->remember("user.{$userId}.permissions", 3600, function () use ($userId) {
    return User::find($userId)->getAllPermissions();
});
```

#### View Caching
```bash
# Cache compiled views
php artisan view:cache

# Clear view cache
php artisan view:clear
```

#### Route Caching
```bash
# Cache routes for production
php artisan route:cache

# Clear route cache
php artisan route:clear
```

### Asset Optimization

#### Vite Configuration
```javascript
// vite.config.js
export default defineConfig({
    build: {
        rollupOptions: {
            output: {
                manualChunks: {
                    vendor: ['axios', '@tiptap/core'],
                    ui: ['@headlessui/vue'],
                },
            },
        },
    },
});
```

#### Image Optimization
```php
// Use responsive images
<img src="{{ $image->getUrl('thumb') }}"
     srcset="{{ $image->getSrcset(['thumb', 'medium', 'large']) }}"
     sizes="(max-width: 768px) 100vw, 50vw">

// Lazy loading
<img loading="lazy" src="image.jpg" alt="Description">
```

### Queue Optimization

#### Job Configuration
```php
// In config/queue.php
'default' => env('QUEUE_CONNECTION', 'database'),

'database' => [
    'connection' => env('DB_QUEUE_CONNECTION'),
    'table' => 'jobs',
    'queue' => 'default',
    'retry_after' => 90,
    'after_commit' => false,
],
```

#### Running Queues
```bash
# Run queue worker
php artisan queue:work

# Run with specific queue
php artisan queue:work --queue=emails

# Run in background
php artisan queue:work --daemon
```

### Frontend Performance

#### JavaScript Optimization
```javascript
// Debounce search inputs
const debounce = (func, wait) => {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
};

// Usage
wire:model.live.debounce.300ms="search"
```

#### CSS Optimization
```css
/* Use CSS custom properties for theming */
:root {
    --primary-color: #3b82f6;
    --secondary-color: #64748b;
}

/* Minimize repaint/reflow */
.transform-gpu {
    transform: translateZ(0);
}
```

---

## 13. Security Guidelines

### Authentication & Authorization

#### Password Security
```php
// Use strong password validation
'password' => 'required|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',

// Password hashing (automatic in Laravel)
$user->password = Hash::make($request->password);
```

#### Two-Factor Authentication
```php
// Enable 2FA for sensitive roles
if ($user->hasRole(['super-admin', 'admin-bidang'])) {
    // Force 2FA setup
    return redirect()->route('two-factor.show');
}
```

#### Session Security
```php
// In config/session.php
'lifetime' => env('SESSION_LIFETIME', 120), // 2 hours
'expire_on_close' => true,
'secure' => env('APP_ENV') === 'production',
'http_only' => true,
'same_site' => 'lax',
```

### Data Protection

#### Input Validation
```php
// Comprehensive validation rules
$validated = $request->validate([
    'name' => 'required|string|max:255|regex:/^[a-zA-Z\s]+$/',
    'email' => 'required|email:rfc,dns|unique:users,email',
    'phone' => 'nullable|regex:/^(\+62|62|0)[8-9][0-9]{7,11}$/',
    'birth_date' => 'required|date|before:today|after:1900-01-01',
]);
```

#### SQL Injection Prevention
```php
// Use Eloquent/Query Builder (automatic protection)
// Bad
DB::select("SELECT * FROM users WHERE id = {$id}");

// Good
User::find($id);
User::where('id', $id)->first();
```

#### XSS Protection
```blade
{{-- Automatic escaping --}}
{{ $user->name }}

{{-- Raw output (use with caution) --}}
{!! $trustedHtml !!}

{{-- JavaScript escaping --}}
<script>
    const userName = @json($user->name);
</script>
```

### File Upload Security

#### File Validation
```php
// Comprehensive file validation
$request->validate([
    'document' => 'required|file|mimes:pdf,doc,docx|max:5120', // 5MB max
    'image' => 'image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
]);

// Secure file storage
$path = $request->file('document')->store('documents', 'public');
```

#### File Access Control
```php
// Check permissions before serving files
public function download(Document $document)
{
    $this->authorize('view', $document);

    return Storage::disk('public')->download($document->file_path);
}
```

### API Security

#### Rate Limiting
```php
// In routes/web.php
Route::middleware(['throttle:60,1'])->group(function () {
    // Rate limited routes
});

// Custom rate limiting
Route::middleware(['throttle:uploads:10,1'])->post('/upload', [UploadController::class, 'store']);
```

#### CORS Configuration
```php
// In config/cors.php
'allowed_origins' => ['https://yourdomain.com'],
'allowed_headers' => ['*'],
'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
'supports_credentials' => true,
```

### Security Monitoring

#### Logging Security Events
```php
// Log authentication attempts
Log::info('User login attempt', [
    'email' => $request->email,
    'ip' => $request->ip(),
    'user_agent' => $request->userAgent(),
]);

// Log suspicious activities
if ($failedAttempts > 5) {
    Log::warning('Multiple failed login attempts', [
        'email' => $request->email,
        'ip' => $request->ip(),
    ]);
}
```

#### Security Headers
```php
// In middleware
$this->headers->set('X-Frame-Options', 'SAMEORIGIN');
$this->headers->set('X-Content-Type-Options', 'nosniff');
$this->headers->set('X-XSS-Protection', '1; mode=block');
$this->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
```

---

## 14. Testing Strategy

### Test Structure
```
tests/
├── Feature/                    # Feature tests (HTTP tests)
│   ├── Auth/
│   │   ├── LoginTest.php
│   │   └── RegistrationTest.php
│   ├── Admin/
│   │   ├── UserManagementTest.php
│   │   └── RoleManagementTest.php
│   └── Generus/
│       └── GenerusManagementTest.php
├── Unit/                       # Unit tests
│   ├── Models/
│   │   └── UserTest.php
│   └── Services/
│       └── ExcelExportTest.php
├── Pest.php                    # Pest configuration
└── TestCase.php               # Base test case
```

### Writing Tests

#### Feature Test Example
```php
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows authenticated users to view dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
                    ->get('/dashboard');

    $response->assertStatus(200)
            ->assertSee('Dashboard');
});

it('prevents unauthenticated users from accessing admin', function () {
    $response = $this->get('/admin/users');

    $response->assertRedirect('/login');
});

it('allows super admin to create users', function () {
    $superAdmin = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($superAdmin)
                    ->post('/admin/users', [
                        'name' => 'John Doe',
                        'email' => 'john@example.com',
                        'password' => 'password123',
                    ]);

    $response->assertRedirect()
            ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);
});
```

#### Unit Test Example
```php
<?php

use App\Models\Generus;
use App\Models\Location;

test('generus belongs to location', function () {
    $location = Location::factory()->create();
    $generus = Generus::factory()->create(['location_id' => $location->id]);

    expect($generus->location)->toBeInstanceOf(Location::class);
    expect($generus->location->id)->toBe($location->id);
});

test('generus has valid levels', function () {
    $validLevels = ['Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah', 'Mahasiswa'];

    foreach ($validLevels as $level) {
        $generus = Generus::factory()->create(['level' => $level]);
        expect($generus->level)->toBe($level);
    }
});

test('generus validates required fields', function () {
    expect(fn() => Generus::factory()->create(['name' => null]))
        ->toThrow(\Illuminate\Database\QueryException::class);
});
```

### Test Data Factories
```php
<?php
// database/factories/GenerusFactory.php

namespace Database\Factories;

use App\Models\Generus;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class GenerusFactory extends Factory
{
    protected $model = Generus::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'birth_place' => $this->faker->city(),
            'birth_date' => $this->faker->dateTimeBetween('-20 years', '-5 years'),
            'gender' => $this->faker->randomElement(['Laki-laki', 'Perempuan']),
            'level' => $this->faker->randomElement([
                'Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah', 'Mahasiswa'
            ]),
            'location_id' => Location::factory(),
            'whatsapp' => $this->faker->phoneNumber(),
        ];
    }

    public function mahasiswa(): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => 'Mahasiswa',
            'university' => $this->faker->company(),
            'major' => $this->faker->jobTitle(),
            'semester' => $this->faker->numberBetween(1, 8),
        ]);
    }
}
```

### Running Tests
```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/Auth/LoginTest.php

# Run tests with coverage
php artisan test --coverage

# Run tests in parallel
php artisan test --parallel

# Run tests for specific group
php artisan test --group=auth

# Generate test coverage report
php artisan test --coverage-html=reports/coverage
```

### Test Best Practices

#### Test Naming
```php
// Good test names
test('user can login with valid credentials')
test('admin can create new user')
test('generus requires location association')
test('form validation prevents invalid data')

// Bad test names
test('test login')
test('test user creation')
test('test generus')
```

#### Test Organization
```php
// Group related tests
describe('User Authentication', function () {
    test('user can login')
    test('user cannot login with wrong password')
    test('user is redirected after login')
});

describe('Generus Management', function () {
    test('admin can create generus')
    test('admin can update generus')
    test('admin can delete generus')
});
```

#### Test Data Management
```php
// Use factories for consistent test data
$user = User::factory()->create();
$generus = Generus::factory()->mahasiswa()->create();

// Use refresh database for clean state
uses(RefreshDatabase::class);

// Seed specific data for tests
beforeEach(function () {
    $this->seed(RoleSeeder::class);
});
```

---

## 15. Deployment Guide

### Environment Preparation

#### Production Environment Setup
```bash
# Server requirements
- Ubuntu 20.04+ / CentOS 8+
- PHP 8.2+ with required extensions
- MySQL 8.0+ or PostgreSQL 13+
- Nginx or Apache
- SSL certificate (Let's Encrypt)
- Redis (optional, for caching/queues)
```

#### Environment Variables
```env
# Production .env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=web_ppg_prod
DB_USERNAME=web_ppg_user
DB_PASSWORD=secure_password

# Security
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=yourdomain.com

# Email
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=app-password
MAIL_ENCRYPTION=tls

# File Storage
FILESYSTEM_DISK=public
AWS_ACCESS_KEY_ID=your-key
AWS_SECRET_ACCESS_KEY=your-secret
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-bucket
```

### Deployment Process

#### Automated Deployment (Recommended)
```bash
# Using Laravel Envoy or Deployer
# Create deploy script
php artisan deploy

# Or using GitHub Actions
# .github/workflows/deploy.yml
name: Deploy to Production
on:
  push:
    branches: [ main ]
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Deploy to server
        run: |
          ssh user@server 'cd /var/www/web-ppg && git pull && composer install --no-dev && npm run build && php artisan migrate'
```

#### Manual Deployment
```bash
# On production server
cd /var/www/web-ppg

# Pull latest changes
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader
npm install && npm run build

# Database migration
php artisan migrate --force

# Cache optimization
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 755 storage bootstrap/cache

# Restart services
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm
```

### Web Server Configuration

#### Nginx Configuration
```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name yourdomain.com www.yourdomain.com;

    # SSL configuration
    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;

    root /var/www/web-ppg/public;
    index index.php index.html;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache static assets
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

#### Apache Configuration
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    Redirect permanent / https://yourdomain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/web-ppg/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/yourdomain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/yourdomain.com/privkey.pem

    <Directory /var/www/web-ppg/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Security headers
    Header always set X-Frame-Options SAMEORIGIN
    Header always set X-XSS-Protection "1; mode=block"
    Header always set X-Content-Type-Options nosniff
</VirtualHost>
```

### SSL Certificate Setup

#### Using Let's Encrypt
```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx

# Get SSL certificate
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com

# Auto-renewal (runs twice daily)
sudo crontab -e
# Add: 0 12 * * * /usr/bin/certbot renew --quiet
```

### Monitoring & Maintenance

#### Health Checks
```php
// routes/web.php
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        return response()->json(['status' => 'ok']);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error'], 500);
    }
});
```

#### Log Monitoring
```bash
# Monitor Laravel logs
tail -f storage/logs/laravel.log

# Monitor PHP errors
tail -f /var/log/php8.2-fpm.log

# Monitor Nginx access logs
tail -f /var/log/nginx/access.log
```

#### Backup Strategy
```bash
# Database backup script
mysqldump -u username -p password web_ppg_prod > backup_$(date +%Y%m%d_%H%M%S).sql

# File backup
tar -czf files_backup_$(date +%Y%m%d_%H%M%S).tar.gz storage/app/

# Automated backup cron
0 2 * * * /path/to/backup-script.sh
```

---

## 16. Troubleshooting

### Common Issues & Solutions

#### Database Connection Issues
```bash
# Check database connection
php artisan tinker
DB::connection()->getPdo();

# Test database credentials
mysql -h localhost -u username -p database_name

# Clear database cache
php artisan config:clear
php artisan cache:clear
```

#### Permission Issues
```bash
# Fix storage permissions
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 755 storage bootstrap/cache

# Check PHP user
ps aux | grep php
```

#### Asset Compilation Issues
```bash
# Clear npm cache
npm cache clean --force

# Reinstall dependencies
rm -rf node_modules package-lock.json
npm install

# Clear Vite cache
rm -rf public/build
npm run build
```

#### Queue Issues
```bash
# Check queue status
php artisan queue:status

# Clear failed jobs
php artisan queue:clear

# Restart queue worker
php artisan queue:restart
```

#### Performance Issues
```bash
# Check PHP memory usage
php -r "echo 'Memory: ' . memory_get_peak_usage(true) / 1024 / 1024 . ' MB' . PHP_EOL;"

# Check database query performance
php artisan tinker
DB::enableQueryLog();
// Run your query
dd(DB::getQueryLog());

# Check cache status
php artisan cache:clear
php artisan config:cache
```

### Debug Mode

#### Enable Debug Mode
```env
APP_DEBUG=true
APP_LOG_LEVEL=debug
```

#### Debug Commands
```bash
# Check application status
php artisan about

# List all routes
php artisan route:list

# Check configuration
php artisan config:show

# Debug database queries
php artisan tinker
DB::listen(function ($query) {
    dump($query->sql, $query->bindings);
});
```

### Error Logging

#### Laravel Logging Configuration
```php
// config/logging.php
'channels' => [
    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
    ],
    'daily' => [
        'driver' => 'daily',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 14,
    ],
],
```

#### Custom Error Pages
```php
// In app/Exceptions/Handler.php
public function render($request, Throwable $exception)
{
    if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
        return response()->view('errors.403', [], 403);
    }

    return parent::render($request, $exception);
}
```

### Performance Monitoring

#### Laravel Telescope (Development)
```bash
composer require laravel/telescope
php artisan telescope:install
php artisan migrate
```

#### Production Monitoring
```bash
# Use tools like:
# - New Relic
# - Blackfire
# - Scout APM
# - Laravel Pulse (Laravel 11+)
```

---

## 17. Contributing Guidelines

### Code of Conduct
- Be respectful and inclusive
- Focus on constructive feedback
- Help newcomers learn and contribute
- Follow Laravel and PHP community standards

### Development Process

#### 1. Choose an Issue
- Check existing issues on GitHub
- Comment on the issue to indicate you're working on it
- Create a new issue if the feature/bug isn't reported

#### 2. Create Feature Branch
```bash
git checkout -b feature/issue-number-description
# Example: git checkout -b feature/123-add-user-export
```

#### 3. Development Standards
- Follow PSR-12 coding standards
- Write comprehensive tests
- Update documentation
- Ensure code passes all quality checks

#### 4. Commit Guidelines
```bash
# Use conventional commits
git commit -m "feat: add user export functionality"
git commit -m "fix: resolve permission check bug"
git commit -m "docs: update API documentation"
git commit -m "refactor: optimize database queries"
```

#### 5. Pull Request Process
- Create descriptive PR title and description
- Reference related issues
- Ensure CI/CD passes
- Request review from maintainers
- Address review feedback

### Code Review Checklist
- [ ] Code follows PSR-12 standards
- [ ] Tests are written and passing
- [ ] Documentation is updated
- [ ] Security considerations addressed
- [ ] Performance impact assessed
- [ ] Database migrations are reversible
- [ ] No breaking changes without discussion

### Release Process
1. **Feature Freeze**: No new features merged
2. **Testing Phase**: Comprehensive testing of all features
3. **Bug Fixes**: Critical bugs addressed
4. **Documentation**: Update all documentation
5. **Release**: Create git tag and deploy
6. **Announcement**: Notify stakeholders

---

## 18. Feature Development Process

### Planning Phase

#### 1. Feature Request
- Create GitHub issue with detailed description
- Include user stories and acceptance criteria
- Estimate complexity and timeline
- Assign to appropriate developer

#### 2. Design & Architecture
- Review existing codebase for similar features
- Design database schema changes
- Plan component structure
- Consider security implications
- Document API changes

#### 3. Implementation Planning
```markdown
# Feature Implementation Plan

## Overview
Brief description of the feature

## Database Changes
- New tables: [list]
- Modified tables: [list]
- Migrations needed: [list]

## Components to Create
- Livewire components: [list]
- Blade views: [list]
- Routes: [list]

## Permissions Required
- New permissions: [list]
- Modified roles: [list]

## Testing Requirements
- Unit tests: [list]
- Feature tests: [list]
- Integration tests: [list]

## Timeline
- Week 1: Database design and migrations
- Week 2: Backend implementation
- Week 3: Frontend development
- Week 4: Testing and documentation
```

### Development Phase

#### 1. Database Design
```php
// Create migration
php artisan make:migration create_feature_table

// Design schema
public function up()
{
    Schema::create('feature_table', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->text('description')->nullable();
        $table->foreignId('user_id')->constrained();
        $table->timestamps();
    });
}
```

#### 2. Model Creation
```php
// Create model
php artisan make:model Feature

// Implement relationships and business logic
class Feature extends Model
{
    protected $fillable = ['name', 'description', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Business logic methods
    public function activate()
    {
        // Implementation
    }
}
```

#### 3. Component Development
```bash
# Create Livewire component
php artisan make:livewire FeatureManagement

# Implement component logic
class FeatureManagement extends Component
{
    // Properties and methods
}
```

#### 4. Route Configuration
```php
// Add routes with proper middleware
Route::middleware(['auth', 'role:admin'])->group(function () {
    Volt::route('features', 'admin.features.index')->name('features.index');
    Volt::route('features/create', 'admin.features.create')->name('features.create');
});
```

#### 5. Permission Setup
```php
// Create permissions
Permission::create(['name' => 'manage features']);
Permission::create(['name' => 'view features']);

// Assign to roles
$adminRole->givePermissionTo(['manage features', 'view features']);
```

### Testing Phase

#### 1. Unit Tests
```php
test('feature can be activated', function () {
    $feature = Feature::factory()->create(['active' => false]);
    
    $feature->activate();
    
    expect($feature->active)->toBeTrue();
});
```

#### 2. Feature Tests
```php
it('admin can create feature', function () {
    $admin = User::factory()->create()->assignRole('admin');
    
    $response = $this->actingAs($admin)
                    ->post('/admin/features', [
                        'name' => 'New Feature',
                        'description' => 'Feature description',
                    ]);
    
    $response->assertRedirect();
    $this->assertDatabaseHas('features', ['name' => 'New Feature']);
});
```

#### 3. Integration Tests
```php
test('feature workflow integration', function () {
    // Test complete user journey
    $user = User::factory()->create();
    // ... complete workflow test
});
```

### Documentation Phase

#### 1. Update Guide
- Add feature to GUIDE.md
- Update API endpoints
- Document new permissions

#### 2. Code Documentation
```php
/**
 * Feature Management Component
 * 
 * Handles CRUD operations for features
 * 
 * @author Developer Name
 * @since 1.1.0
 */
class FeatureManagement extends Component
{
    /**
     * Create a new feature
     * 
     * @param array $data Feature data
     * @return Feature
     */
    public function createFeature(array $data): Feature
    {
        // Implementation
    }
}
```

#### 3. User Documentation
- Update user guides
- Create feature walkthrough
- Document configuration options

### Deployment Phase

#### 1. Pre-deployment Checklist
- [ ] Database migrations tested
- [ ] Permissions configured
- [ ] Routes registered
- [ ] Tests passing
- [ ] Documentation updated
- [ ] Backup created

#### 2. Deployment Steps
```bash
# Deploy to staging first
git push origin feature/new-feature
# Test on staging environment

# Deploy to production
git checkout main
git merge feature/new-feature
git push origin main
# Run deployment script
```

#### 3. Post-deployment
- Monitor application logs
- Check feature functionality
- Update stakeholders
- Plan next iteration

### Maintenance Phase

#### 1. Monitoring
- Track feature usage
- Monitor performance metrics
- Collect user feedback

#### 2. Bug Fixes
- Address reported issues
- Create hotfixes if critical
- Update tests for bug fixes

#### 3. Enhancements
- Plan feature improvements
- Gather user requirements
- Schedule enhancement releases

---

## Support & Documentation
