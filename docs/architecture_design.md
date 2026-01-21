# Kiến Trúc Hệ Thống - Web8s

## Sơ Đồ Tổng Quan

```mermaid
graph TB
    subgraph Client["Client Layer (Trình duyệt)"]
        UI[User Interface<br/>HTML/CSS/JavaScript]
        AJAX[AJAX Requests]
        Monitor[Session Monitor JS]
    end
    
    subgraph WebServer["Web Server Layer (XAMPP/IIS)"]
        Apache[Apache/IIS Server]
        Rewrite[URL Rewriting]
        Static[Static File Serving]
    end
    
    subgraph Application["Application Layer (PHP)"]
        Frontend[Frontend Pages<br/>index.php, xkldjp.php, etc.]
        Admin[Admin Panel<br/>dashboard.php, users, etc.]
        API[Backend API<br/>session_check, news_api, etc.]
    end
    
    subgraph Business["Business Logic Layer"]
        Auth[Authentication Service]
        Perm[Permission Service]
        CMS[Content Management]
        Reg[Registration Service]
        NewsServ[News Service]
        Session[Session Management]
    end
    
    subgraph DataAccess["Data Access Layer"]
        Repo[Repositories<br/>UserRepo, NewsRepo, etc.]
        DBConn[Database Connection]
        Query[Query Builder]
    end
    
    subgraph Database["Database Layer"]
        MySQL[(MySQL Database<br/>Users, News, CMS, etc.)]
    end
    
    subgraph Security["Security Layer"]
        CSRF[CSRF Protection]
        Valid[Input Validation]
        RBAC[Role-Based Access Control]
        SessionSec[Session Security]
    end
    
    subgraph External["External Services"]
        Upload[Image Upload/Storage]
        Email[Email Notifications]
    end
    
    UI --> AJAX
    AJAX --> Apache
    Monitor --> AJAX
    
    Apache --> Rewrite
    Apache --> Static
    Rewrite --> Frontend
    Rewrite --> Admin
    Rewrite --> API
    
    Frontend --> CMS
    Frontend --> NewsServ
    Admin --> Auth
    Admin --> Perm
    Admin --> CMS
    Admin --> Reg
    API --> Session
    API --> Auth
    
    Auth --> RBAC
    Auth --> SessionSec
    CMS --> Repo
    Reg --> Repo
    NewsServ --> Repo
    Session --> Repo
    Perm --> Repo
    
    Repo --> DBConn
    DBConn --> Query
    Query --> MySQL
    
    RBAC -.-> Perm
    CSRF -.-> API
    Valid -.-> Business
    SessionSec -.-> Session
    
    CMS --> Upload
    Reg --> Email
    
    style Client fill:#e3f2fd
    style WebServer fill:#fff3e0
    style Application fill:#f3e5f5
    style Business fill:#e8f5e9
    style DataAccess fill:#fff9c4
    style Database fill:#ffccbc
    style Security fill:#ffcdd2
    style External fill:#f0f4c3
```

## Chi Tiết Các Thành Phần

### 1. **Client Layer** - Lớp khách hàng

#### User Interface
- **HTML/CSS**: Giao diện người dùng responsive
- **JavaScript**: Tương tác động, validation form
- **Session Monitor**: Giám sát session timeout, cảnh báo người dùng

#### AJAX Communication
- Gọi API không reload trang
- Xử lý response JSON
- Error handling

---

### 2. **Web Server Layer** - Lớp máy chủ web

#### Apache/IIS
- Xử lý HTTP requests
- Load balancing (nếu cần)
- SSL/TLS termination

#### URL Rewriting
```apache
# .htaccess hoặc web.config
RewriteRule ^([a-z0-9-]+)$ index.php?page=$1 [L,QSA]
```

#### Static Files
- CSS, JavaScript, Images
- Caching headers
- Compression (gzip)

---

### 3. **Application Layer** - Lớp ứng dụng

#### Frontend Pages
- **index.php**: Trang chủ
- **xkldjp.php, xkldhan.php, etc.**: Các trang xuất khẩu lao động
- **news.php**: Trang tin tức
- **contact.php**: Liên hệ
- **privacy.php, terms.php**: Chính sách

**Cấu trúc mỗi trang:**
```php
<?php
require_once 'includes/config.php';
require_once 'includes/content_helper.php';

// Load CMS content
$content = loadPageContent('page_name');

// Render page with content
include 'templates/header.php';
// ... page content
include 'templates/footer.php';
?>
```

#### Admin Panel
- **dashboard.php**: Tổng quan, thống kê
- User management
- CMS content editor
- Registration management
- Contact management
- News management

#### Backend API
- **session_check.php**: Kiểm tra session còn hợp lệ
- **session_activity.php**: Cập nhật last_activity
- **news_api.php**: CRUD tin tức
- **registration_api.php**: Xử lý đăng ký
- **contact_api.php**: Xử lý liên hệ

**API Response Format:**
```json
{
  "success": true,
  "data": { ... },
  "message": "Operation successful",
  "errors": []
}
```

---

### 4. **Business Logic Layer** - Lớp nghiệp vụ

#### Authentication Service
```php
class AuthenticationService {
    public function login($username, $password);
    public function logout($userId);
    public function verifySession($token);
    public function refreshSession($userId);
}
```

#### Permission Service
```php
class PermissionService {
    public function hasPermission($role, $permission);
    public function getRolePermissions($role);
    public function checkAccess($userId, $resource);
}
```

#### Content Management Service
```php
class CMSService {
    public function getContent($page, $key);
    public function updateContent($page, $key, $value, $userId);
    public function uploadImage($file, $page);
}
```

#### Registration Service
```php
class RegistrationService {
    public function createRegistration($data);
    public function updateStatus($id, $status);
    public function sendConfirmationEmail($registrationId);
}
```

#### News Service
```php
class NewsService {
    public function getPublishedNews($limit, $offset);
    public function getNewsBySlug($slug);
    public function createNews($data, $authorId);
    public function incrementViews($newsId);
}
```

#### Session Management
```php
class SessionService {
    public function create($userId, $ipAddress, $userAgent);
    public function validate($token);
    public function updateActivity($token);
    public function destroy($token);
    public function cleanExpired();
}
```

---

### 5. **Data Access Layer** - Lớp truy xuất dữ liệu

#### Repository Pattern
```php
interface RepositoryInterface {
    public function find($id);
    public function findAll();
    public function create($data);
    public function update($id, $data);
    public function delete($id);
}

class UserRepository implements RepositoryInterface {
    public function findByUsername($username);
    public function findByEmail($email);
    public function updateLastActivity($userId);
}

class NewsRepository implements RepositoryInterface {
    public function findPublished($limit, $offset);
    public function findBySlug($slug);
    public function findByCategory($category);
}
```

#### Database Connection
```php
class Database {
    private static $instance = null;
    private $connection;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}
```

---

### 6. **Security Layer** - Lớp bảo mật

#### CSRF Protection
```php
function generateCSRFToken() {
    return bin2hex(random_bytes(32));
}

function verifyCSRFToken($token) {
    return hash_equals($_SESSION['csrf_token'], $token);
}
```

#### Input Validation
```php
class Validator {
    public function sanitizeInput($data);
    public function validateEmail($email);
    public function validatePhone($phone);
    public function validateRequired($fields, $data);
}
```

#### Role-Based Access Control (RBAC)
```php
function checkPermission($requiredRole) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $roleHierarchy = ['ADMIN' => 3, 'MANAGER' => 2, 'USER' => 1];
    return $roleHierarchy[$_SESSION['user_role']] >= $roleHierarchy[$requiredRole];
}
```

#### Session Security
- Session timeout (configurable)
- Session fixation prevention
- Secure cookie flags (httpOnly, secure)
- IP validation (optional)
- User agent validation (optional)

---

### 7. **Database Layer** - Lớp cơ sở dữ liệu

#### MySQL Database
- **Engine**: InnoDB (hỗ trợ transactions, foreign keys)
- **Charset**: utf8mb4 (hỗ trợ emoji, tiếng Việt)
- **Collation**: utf8mb4_unicode_ci

#### Connection Pooling
```php
$config = [
    'host' => 'localhost',
    'database' => 'web8s',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];
```

---

### 8. **External Services** - Dịch vụ bên ngoài

#### Image Upload/Storage
- Upload directory: `/uploads/`
- Validation: file type, size
- Image optimization/resizing
- Thumbnail generation

#### Email Notifications
- **Library**: PHPMailer
- **SMTP Configuration**
- Email templates
- Queue system (optional)

---

## Luồng Xử Lý (Data Flow)

### Luồng Đăng Nhập
```mermaid
sequenceDiagram
    participant U as User
    participant C as Client
    participant W as Web Server
    participant A as Auth Service
    participant S as Session Service
    participant D as Database
    
    U->>C: Nhập username/password
    C->>W: POST /admin/login
    W->>A: authenticate(username, password)
    A->>D: Query user by username
    D-->>A: User data
    A->>A: Verify password hash
    A->>S: createSession(userId)
    S->>D: Insert session record
    D-->>S: Session created
    S-->>A: Session token
    A-->>W: Auth success + token
    W-->>C: Set session cookie
    C-->>U: Redirect to dashboard
```

### Luồng Kiểm Tra Session
```mermaid
sequenceDiagram
    participant C as Client (session_monitor.js)
    participant W as Web Server
    participant S as Session Service
    participant D as Database
    
    loop Every 30 seconds
        C->>W: GET /backend_api/session_check.php
        W->>S: validateSession(token)
        S->>D: Query session by token
        D-->>S: Session data
        S->>S: Check expires_at
        alt Session valid
            S-->>W: {active: true, remaining: 1200}
            W-->>C: Session OK
            C->>C: Calculate warning time
        else Session expired
            S-->>W: {active: false}
            W-->>C: Session expired
            C->>C: Redirect to login
        end
    end
```

### Luồng Cập Nhật CMS Content
```mermaid
sequenceDiagram
    participant A as Admin
    participant C as Client
    participant W as Web Server
    participant P as Permission Service
    participant CMS as CMS Service
    participant D as Database
    
    A->>C: Edit content in visual editor
    C->>W: POST /admin/update_content.php
    W->>P: checkPermission(userId, 'manage_cms')
    P->>D: Query role_permissions
    D-->>P: Permission data
    P-->>W: Permission granted
    W->>CMS: updateContent(page, key, value, userId)
    CMS->>D: UPDATE cms_content
    D-->>CMS: Update successful
    CMS-->>W: Success response
    W-->>C: {success: true}
    C-->>A: Show success message
```

### Luồng Đăng Ký Chương Trình
```mermaid
sequenceDiagram
    participant U as User
    participant C as Client
    participant W as Web Server
    participant V as Validator
    participant R as Registration Service
    participant E as Email Service
    participant D as Database
    
    U->>C: Fill registration form
    C->>W: POST /backend_api/register.php
    W->>V: validateInput(data)
    V-->>W: Validation result
    alt Valid input
        W->>R: createRegistration(data)
        R->>D: INSERT INTO registrations
        D-->>R: Registration ID
        R->>E: sendConfirmationEmail(registrationId)
        E->>E: Send email
        R-->>W: Success
        W-->>C: {success: true, id: 123}
        C-->>U: Show success message
    else Invalid input
        W-->>C: {success: false, errors: [...]}
        C-->>U: Show validation errors
    end
```

---

## Cấu Trúc Thư Mục

```
c:/xampp/htdocs/web8s/
├── admin/                          # Admin panel
│   ├── dashboard.php               # Main dashboard
│   ├── includes/
│   │   └── auth_check.php          # Admin authentication
│   ├── js/
│   │   └── session_monitor.js      # Session monitoring
│   └── css/
│       └── admin.css
│
├── backend_api/                    # Backend API endpoints
│   ├── session_check.php           # Session validation
│   ├── session_activity.php        # Update last activity
│   ├── news_api.php                # News CRUD
│   ├── registration_api.php        # Registration handling
│   └── contact_api.php             # Contact form
│
├── user/                           # User dashboard (if applicable)
│   └── dashboard.php
│
├── fonend/                         # Frontend assets
│   ├── style.css
│   ├── js/
│   └── images/
│
├── includes/                       # Shared includes
│   ├── config.php                  # Database config
│   ├── content_helper.php          # CMS helper functions
│   └── functions.php               # Utility functions
│
├── services/                       # Business logic
│   ├── AuthenticationService.php
│   ├── PermissionService.php
│   ├── CMSService.php
│   ├── RegistrationService.php
│   ├── NewsService.php
│   └── SessionService.php
│
├── repositories/                   # Data access
│   ├── UserRepository.php
│   ├── NewsRepository.php
│   ├── RegistrationRepository.php
│   ├── CMSRepository.php
│   └── SessionRepository.php
│
├── templates/                      # Reusable templates
│   ├── header.php
│   ├── footer.php
│   └── navigation.php
│
├── uploads/                        # User uploads
│   ├── images/
│   └── documents/
│
├── index.php                       # Homepage
├── xkldjp.php                      # XKLD Japan page
├── xkldhan.php                     # XKLD Korea page
├── xklddailoan.php                 # XKLD Taiwan page
├── xkldchauau.php                  # XKLD AU/EU page
├── news.php                        # News listing
├── contact.php                     # Contact page
├── privacy.php                     # Privacy policy
├── terms.php                       # Terms of use
├── .htaccess                       # Apache rewrite rules
└── web.config                      # IIS rewrite rules (if using IIS)
```

---

## Deployment Architecture

```mermaid
graph TB
    subgraph Production["Production Environment"]
        LB[Load Balancer<br/>Nginx/HAProxy]
        
        subgraph WebServers["Web Servers"]
            WS1[Web Server 1<br/>Apache/PHP]
            WS2[Web Server 2<br/>Apache/PHP]
        end
        
        subgraph Database["Database Cluster"]
            Master[(MySQL Master<br/>Read/Write)]
            Slave1[(MySQL Slave 1<br/>Read Only)]
            Slave2[(MySQL Slave 2<br/>Read Only)]
        end
        
        Cache[Redis/Memcached<br/>Session Store]
        Storage[File Storage<br/>NFS/S3]
    end
    
    Internet((Internet)) --> LB
    LB --> WS1
    LB --> WS2
    
    WS1 --> Master
    WS1 --> Slave1
    WS2 --> Master
    WS2 --> Slave2
    
    Master -.Replication.-> Slave1
    Master -.Replication.-> Slave2
    
    WS1 --> Cache
    WS2 --> Cache
    
    WS1 --> Storage
    WS2 --> Storage
    
    style Production fill:#e8eaf6
    style WebServers fill:#c5cae9
    style Database fill:#ffcdd2
```

---

## Best Practices

### 1. **Security**
- ✅ Sử dụng prepared statements (PDO)
- ✅ CSRF protection cho mọi form
- ✅ XSS prevention (htmlspecialchars)
- ✅ Password hashing (password_hash, bcrypt)
- ✅ HTTPS only (production)
- ✅ Secure session configuration

### 2. **Performance**
- ✅ Database indexing
- ✅ Query optimization
- ✅ Caching (Redis/Memcached)
- ✅ Lazy loading images
- ✅ Minify CSS/JS
- ✅ Gzip compression

### 3. **Maintainability**
- ✅ Separation of concerns (MVC-like)
- ✅ Repository pattern
- ✅ Service layer
- ✅ Consistent naming conventions
- ✅ Code documentation
- ✅ Error logging

### 4. **Scalability**
- ✅ Stateless application design
- ✅ Session store externalization
- ✅ Database read replicas
- ✅ Horizontal scaling capability
- ✅ CDN for static assets
