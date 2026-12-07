# Daftar Relasi Database ProjectHub

Daftar ini disusun dari foreign key pada migration tabel aplikasi ProjectHub.
Tabel `users` disertakan karena menjadi bagian dari relasi ProjectHub; tabel
infrastruktur Laravel seperti `sessions`, `jobs`, dan `cache` tidak dibahas.

## Relasi

Nama relasi pada tabel menggunakan satu kata dasar yang netral terhadap arah.
Contohnya, **Unggah** dapat dibaca sebagai `users mengunggah task_attachments`
atau `task_attachments diunggah oleh users`. Kardinalitas ditulis dari
**Tabel A ke Tabel B**. Contoh `1:M` berarti satu baris di Tabel A dapat
berhubungan dengan banyak baris di Tabel B. Kolom atribut penghubung tetap
menampilkan pasangan kolom **foreign key → primary key (FK → PK)** yang
menghubungkan kedua tabel.

| Tabel A | Nama relasi (kata dasar) | Tabel B | Kardinalitas | Atribut penghubung (FK → PK) |
|---|---|---|---|---|
| `departments` | Memiliki | `users` | 1:M | `users.department_id` → `departments.id` |
| `users` | Membuat | `projects` | 1:M | `projects.created_by` → `users.id` |
| `projects` | Memiliki | `project_stages` | 1:M | `project_stages.project_id` → `projects.id` |
| `projects` | Tahap aktif | `project_stages` | M:0..1* | `projects.current_stage_id` → `project_stages.id` |
| `projects` | Mengaitkan | `project_members` | 1:M | `project_members.project_id` → `projects.id` |
| `users` | Mengaitkan | `project_members` | 1:M | `project_members.user_id` → `users.id` |
| `projects` | Memiliki | `tasks` | 1:M | `tasks.project_id` → `projects.id` |
| `project_stages` | Mengelompokkan | `tasks` | 1:M | `tasks.project_stage_id` → `project_stages.id` |
| `users` | Membuat; Membatalkan | `tasks` | 1:M untuk masing-masing atribut | `tasks.created_by` → `users.id`; `tasks.cancelled_by` → `users.id` |
| `tasks` | Memiliki | `task_attachments` | 1:M | `task_attachments.task_id` → `tasks.id` |
| `users` | Unggah | `task_attachments` | 1:M | `task_attachments.uploaded_by` → `users.id` |
| `tasks` | Menugaskan | `task_assignees` | 1:M | `task_assignees.task_id` → `tasks.id` |
| `users` | Menugaskan | `task_assignees` | 1:M | `task_assignees.user_id` → `users.id` |
| `tasks` | Memiliki | `subtasks` | 1:M | `subtasks.task_id` → `tasks.id` |
| `users` | Membuat; Menyelesaikan | `subtasks` | 1:M untuk masing-masing atribut | `subtasks.created_by` → `users.id`; `subtasks.completed_by` → `users.id` |
| `subtasks` | Memiliki | `subtask_attachments` | 1:M | `subtask_attachments.subtask_id` → `subtasks.id` |
| `users` | Unggah | `subtask_attachments` | 1:M | `subtask_attachments.uploaded_by` → `users.id` |
| `tasks` | Merevisi | `revision_items` | 1:M | `revision_items.task_id` → `tasks.id` |
| `users` | Membuat; Menyelesaikan | `revision_items` | 1:M untuk masing-masing atribut | `revision_items.created_by` → `users.id`; `revision_items.resolved_by` → `users.id` |
| `projects` | Mencatat | `project_completion_exceptions` | 1:M | `project_completion_exceptions.project_id` → `projects.id` |
| `tasks` | Mencatat | `project_completion_exceptions` | 1:M* | `project_completion_exceptions.task_id` → `tasks.id` |
| `users` | Memberi | `project_completion_exceptions` | 1:M | `project_completion_exceptions.waived_by` → `users.id` |
| `revision_items` | Memiliki | `revision_attachments` | 1:M | `revision_attachments.revision_item_id` → `revision_items.id` |
| `users` | Unggah | `revision_attachments` | 1:M | `revision_attachments.uploaded_by` → `users.id` |

Terdapat **24 kelompok relasi** pada tabel di atas dan **27 atribut foreign
key**. Relasi lampiran tugas menambahkan dua foreign key: satu ke `tasks` dan
satu ke `users` sebagai pengunggah. Tiga kelompok relasi pengguna ke tugas,
subtugas, dan revisi masing-masing memuat dua foreign key dengan peran berbeda.

## ERD ringkas

Diagram Mermaid berikut merangkum seluruh 13 tabel. Namun, impor Mermaid ke
Draw.io tidak mempertahankan ukuran dan tata letak shape secara konsisten.
File native [ProjectHub-ERD.drawio](./ProjectHub-ERD.drawio) belum disinkronkan
untuk menambahkan tabel `departments`. Untuk format diagram jurnal, kotak tabel
berukuran 288 × 128 dan belah ketupat 120 × 120. Konektor memakai
rute siku otomatis, sementara shape memiliki latar putih agar garis tidak
tampak menembus tabel. Beberapa foreign key antara pasangan tabel yang sama
diringkas menjadi satu relasi; rincian tetap tersedia pada tabel Relasi di atas.
File Draw.io menyediakan halaman atribut terpisah untuk tabel selain `users`,
tetapi halaman `departments` belum ditambahkan; atribut primary key dan foreign
key digarisbawahi.

```mermaid
---
config:
  layout: elk
  flowchart:
    nodeSpacing: 32
    rankSpacing: 42
    padding: 6
    wrappingWidth: 250
  elk:
    algorithm: stress
---
flowchart LR
    DEPARTMENTS["departments"]
    USERS["users"]
    PROJECTS["projects"]
    PROJECT_STAGES["project_stages"]
    PROJECT_MEMBERS["project_members"]
    TASKS["tasks"]
    TASK_ASSIGNEES["task_assignees"]
    TASK_ATTACHMENTS["task_attachments"]
    SUBTASKS["subtasks"]
    SUBTASK_ATTACHMENTS["subtask_attachments"]
    REVISION_ITEMS["revision_items"]
    REVISION_ATTACHMENTS["revision_attachments"]
    EXCEPTIONS["project_completion_exceptions"]

    R_DEPARTMENT_USERS{"Miliki"}
    DEPARTMENTS ---|1| R_DEPARTMENT_USERS
    R_DEPARTMENT_USERS ---|M| USERS

    R_PROJECT_CREATOR{"Buat"}
    USERS ---|1| R_PROJECT_CREATOR
    R_PROJECT_CREATOR ---|M| PROJECTS

    R_PROJECT_STAGES{"Tahap"}
    PROJECTS ---|1| R_PROJECT_STAGES
    R_PROJECT_STAGES ---|M| PROJECT_STAGES

    R_PROJECT_MEMBERSHIP{"Angg"}
    PROJECTS ---|1| R_PROJECT_MEMBERSHIP
    R_PROJECT_MEMBERSHIP ---|M| PROJECT_MEMBERS

    R_USER_MEMBERSHIP{"Angg"}
    USERS ---|1| R_USER_MEMBERSHIP
    R_USER_MEMBERSHIP ---|M| PROJECT_MEMBERS

    R_PROJECT_TASKS{"Punya"}
    PROJECTS ---|1| R_PROJECT_TASKS
    R_PROJECT_TASKS ---|M| TASKS

    R_STAGE_TASKS{"Grup"}
    PROJECT_STAGES ---|1| R_STAGE_TASKS
    R_STAGE_TASKS ---|M| TASKS

    R_USER_TASKS{"Kelola"}
    USERS ---|1| R_USER_TASKS
    R_USER_TASKS ---|M| TASKS

    R_TASK_ASSIGNEE{"Tugas"}
    TASKS ---|1| R_TASK_ASSIGNEE
    R_TASK_ASSIGNEE ---|M| TASK_ASSIGNEES

    R_USER_ASSIGNEE{"Terima"}
    USERS ---|1| R_USER_ASSIGNEE
    R_USER_ASSIGNEE ---|M| TASK_ASSIGNEES

    R_TASK_ATTACHMENT{"Lampir"}
    TASKS ---|1| R_TASK_ATTACHMENT
    R_TASK_ATTACHMENT ---|M| TASK_ATTACHMENTS

    R_TASK_UPLOADER{"Unggah"}
    USERS ---|1| R_TASK_UPLOADER
    R_TASK_UPLOADER ---|M| TASK_ATTACHMENTS

    R_SUBTASK{"Bagi"}
    TASKS ---|1| R_SUBTASK
    R_SUBTASK ---|M| SUBTASKS

    R_USER_SUBTASKS{"Kelola"}
    USERS ---|1| R_USER_SUBTASKS
    R_USER_SUBTASKS ---|M| SUBTASKS

    R_SUBTASK_ATTACHMENT{"Lampir"}
    SUBTASKS ---|1| R_SUBTASK_ATTACHMENT
    R_SUBTASK_ATTACHMENT ---|M| SUBTASK_ATTACHMENTS

    R_SUBTASK_UPLOADER{"Unggah"}
    USERS ---|1| R_SUBTASK_UPLOADER
    R_SUBTASK_UPLOADER ---|M| SUBTASK_ATTACHMENTS

    R_REVISION{"Revisi"}
    TASKS ---|1| R_REVISION
    R_REVISION ---|M| REVISION_ITEMS

    R_USER_REVISIONS{"Kelola"}
    USERS ---|1| R_USER_REVISIONS
    R_USER_REVISIONS ---|M| REVISION_ITEMS

    R_REVISION_ATTACHMENT{"Lampir"}
    REVISION_ITEMS ---|1| R_REVISION_ATTACHMENT
    R_REVISION_ATTACHMENT ---|M| REVISION_ATTACHMENTS

    R_REVISION_UPLOADER{"Unggah"}
    USERS ---|1| R_REVISION_UPLOADER
    R_REVISION_UPLOADER ---|M| REVISION_ATTACHMENTS

    R_PROJECT_EXCEPTION{"Catat"}
    PROJECTS ---|1| R_PROJECT_EXCEPTION
    R_PROJECT_EXCEPTION ---|M| EXCEPTIONS

    R_TASK_EXCEPTION{"Kait"}
    TASKS ---|0..1| R_TASK_EXCEPTION
    R_TASK_EXCEPTION ---|0..M| EXCEPTIONS

    R_USER_EXCEPTION{"Beri"}
    USERS ---|1| R_USER_EXCEPTION
    R_USER_EXCEPTION ---|M| EXCEPTIONS

    classDef table fill:#fff,stroke:#111,stroke-width:2px,font-size:16px,font-weight:bold,width:288px,height:128px,padding:8px;
    classDef relation fill:#fff,stroke:#777,stroke-width:1px,font-size:11px,width:120px,height:120px,padding:2px;
    class DEPARTMENTS,USERS,PROJECTS,PROJECT_STAGES,PROJECT_MEMBERS,TASKS,TASK_ASSIGNEES,TASK_ATTACHMENTS,SUBTASKS,SUBTASK_ATTACHMENTS,REVISION_ITEMS,REVISION_ATTACHMENTS,EXCEPTIONS table
    class R_DEPARTMENT_USERS,R_PROJECT_CREATOR,R_PROJECT_STAGES,R_PROJECT_MEMBERSHIP,R_USER_MEMBERSHIP,R_PROJECT_TASKS,R_STAGE_TASKS,R_USER_TASKS,R_TASK_ASSIGNEE,R_USER_ASSIGNEE,R_TASK_ATTACHMENT,R_TASK_UPLOADER,R_SUBTASK,R_USER_SUBTASKS,R_SUBTASK_ATTACHMENT,R_SUBTASK_UPLOADER,R_REVISION,R_USER_REVISIONS,R_REVISION_ATTACHMENT,R_REVISION_UPLOADER,R_PROJECT_EXCEPTION,R_TASK_EXCEPTION,R_USER_EXCEPTION relation
```

Relasi many-to-many ditunjukkan lewat tabel penghubung: `project_members`
menghubungkan `projects.id` dan `users.id`, sedangkan `task_assignees`
menghubungkan `tasks.id` dan `users.id`. Pasangan kolom pada masing-masing
tabel penghubung dibatasi unik agar hubungan yang sama tidak tercatat dua kali.

Relasi `projects`–`project_stages` pada diagram merangkum kepemilikan tahap.
Penunjuk tahap aktif (`projects.current_stage_id`) merupakan FK tambahan antara
pasangan tabel yang sama dan tidak digambar sebagai relasi terpisah.

## Tahap aktif proyek

Relasi `projects.current_stage_id` → `project_stages.id` **bukan** berarti tahap
mengaktifkan proyek. Artinya, satu proyek menunjuk ke tahap yang sedang aktif.
Proyek dapat belum memiliki tahap aktif (`current_stage_id` kosong) atau
menunjuk ke satu tahap. Kolom ini tidak unik, sehingga sebuah tahap secara
teknis dapat ditunjuk sebagai tahap aktif oleh beberapa proyek.

## Catatan kardinalitas

- Setiap atribut foreign key menghubungkan baris pada tabel pemilik atribut ke
  paling banyak satu baris pada tabel yang dirujuk. Jika foreign key tidak unik,
  beberapa baris dapat merujuk ke baris yang sama, sehingga sisi sebaliknya
  umumnya `1:M`.
- `projects.current_stage_id` boleh kosong. Setiap proyek memiliki nol atau satu
  tahap aktif; migration tidak membatasi agar satu tahap hanya menjadi tahap
  aktif untuk satu proyek. Karena itu kardinalitas dari `projects` ke
  `project_stages` adalah `M:0..1`.
- `project_completion_exceptions.task_id` boleh kosong. Migration membuat
  pasangan `project_id` dan `task_id` unik, tetapi tidak menetapkan foreign key
  gabungan yang memastikan tugas tersebut berasal dari proyek yang sama.
- Atribut berikut opsional karena kolomnya nullable: `tasks.cancelled_by`,
  `subtasks.completed_by`, `revision_items.resolved_by`,
  `projects.current_stage_id`, `users.department_id`, dan
  `project_completion_exceptions.task_id`. Metadata `task_attachments.mime_type`
  dan `task_attachments.file_size` juga nullable.
- Penghapusan departemen dibatasi selama masih ada akun yang memakai
  `users.department_id` tersebut (`restrictOnDelete`).
- Penghapusan task menghapus baris `task_attachments` melalui
  `task_attachments.task_id` yang memakai `cascadeOnDelete`; penghapusan akun
  pengunggah dibatasi oleh `task_attachments.uploaded_by` yang memakai
  `restrictOnDelete`.
- Nama relasi adalah kata dasar konseptual yang dapat dibentuk menjadi kalimat
  aktif atau pasif sesuai arah pembacaan ERD;
  nama kolom foreign key dan tabel tujuan mengikuti migration.
