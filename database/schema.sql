-- =============================================
-- Sistema de Gestión de Citas - MySQL
-- Base de Datos: SistemaGestionCitas
-- =============================================

CREATE DATABASE IF NOT EXISTS SistemaGestionCitas;
USE SistemaGestionCitas;

-- =============================================
-- TABLAS DE PLANES Y SUSCRIPCIONES
-- =============================================

-- Tabla de Planes de Suscripción
CREATE TABLE SubscriptionPlans (
    PlanId INT PRIMARY KEY AUTO_INCREMENT,
    PlanName VARCHAR(100) NOT NULL UNIQUE,
    Description VARCHAR(500),
    MonthlyPrice DECIMAL(10, 2) NOT NULL,
    AnnualPrice DECIMAL(10, 2) NOT NULL,
    MaxUsers INT NOT NULL,
    MaxAppointmentsPerMonth INT NOT NULL,
    HasReports TINYINT(1) DEFAULT 0,
    HasNotifications TINYINT(1) DEFAULT 0,
    HasCustomBranding TINYINT(1) DEFAULT 0,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tenants (Organizaciones/Negocios)
CREATE TABLE Tenants (
    TenantId INT PRIMARY KEY AUTO_INCREMENT,
    BusinessName VARCHAR(200) NOT NULL,
    BusinessType VARCHAR(100),
    ContactEmail VARCHAR(255) NOT NULL,
    ContactPhone VARCHAR(20),
    Address VARCHAR(500),
    City VARCHAR(100),
    Country VARCHAR(100),
    LogoUrl VARCHAR(500),
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenants_active (IsActive),
    INDEX idx_tenants_email (ContactEmail)
);

-- Tabla de Suscripciones
CREATE TABLE Subscriptions (
    SubscriptionId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    PlanId INT NOT NULL,
    StartDate DATETIME NOT NULL,
    EndDate DATETIME NULL,
    Status VARCHAR(50) NOT NULL DEFAULT 'Active',
    BillingCycle VARCHAR(20) NOT NULL DEFAULT 'Monthly',
    Amount DECIMAL(10, 2) NOT NULL,
    NextBillingDate DATETIME NULL,
    CancelledAt DATETIME NULL,
    CancellationReason VARCHAR(500) NULL,
    AutoRenew TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId) ON DELETE CASCADE,
    FOREIGN KEY (PlanId) REFERENCES SubscriptionPlans(PlanId),
    INDEX idx_subscriptions_tenant (TenantId),
    INDEX idx_subscriptions_status (Status)
);

-- =============================================
-- TABLAS DE USUARIOS Y ROLES
-- =============================================

-- Tabla de Super Administradores del Sistema
CREATE TABLE SystemAdmins (
    AdminId INT PRIMARY KEY AUTO_INCREMENT,
    Email VARCHAR(255) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    FirstName VARCHAR(100) NOT NULL,
    LastName VARCHAR(100) NOT NULL,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    LastLoginAt DATETIME NULL
);

-- Tabla de Usuarios de Tenants (Administradores)
CREATE TABLE TenantUsers (
    UserId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    Email VARCHAR(255) NOT NULL,
    PasswordHash VARCHAR(255) NOT NULL,
    FirstName VARCHAR(100) NOT NULL,
    LastName VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NULL,
    Role VARCHAR(50) NOT NULL DEFAULT 'Admin',
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    LastLogin DATETIME NULL,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId) ON DELETE CASCADE,
    UNIQUE KEY unique_tenant_email (TenantId, Email),
    INDEX idx_tenant_users_tenant (TenantId),
    INDEX idx_tenant_users_email (Email)
);

-- Tabla de Clientes Finales
CREATE TABLE Clients (
    ClientId INT PRIMARY KEY AUTO_INCREMENT,
    Email VARCHAR(255) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    FirstName VARCHAR(100) NOT NULL,
    LastName VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NULL,
    DateOfBirth DATE NULL,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    LastLogin DATETIME NULL,
    INDEX idx_clients_email (Email)
);

-- =============================================
-- TABLAS DE SERVICIOS
-- =============================================

-- Categorías de Servicios
CREATE TABLE ServiceCategories (
    CategoryId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    CategoryName VARCHAR(100) NOT NULL,
    Description VARCHAR(500),
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId) ON DELETE CASCADE,
    INDEX idx_categories_tenant (TenantId)
);

-- Servicios
CREATE TABLE Services (
    ServiceId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    CategoryId INT NOT NULL,
    ServiceName VARCHAR(200) NOT NULL,
    Description TEXT,
    DurationMinutes INT NOT NULL,
    Price DECIMAL(10, 2) NOT NULL,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId) ON DELETE CASCADE,
    FOREIGN KEY (CategoryId) REFERENCES ServiceCategories(CategoryId),
    INDEX idx_services_tenant (TenantId),
    INDEX idx_services_category (CategoryId)
);

-- =============================================
-- TABLAS DE HORARIOS
-- =============================================

-- Horarios
CREATE TABLE Schedules (
    ScheduleId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    DayOfWeek INT NOT NULL,
    StartTime TIME NOT NULL,
    EndTime TIME NOT NULL,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId) ON DELETE CASCADE,
    CHECK (DayOfWeek BETWEEN 0 AND 6),
    CHECK (EndTime > StartTime),
    INDEX idx_schedules_tenant (TenantId)
);

-- =============================================
-- TABLAS DE CITAS
-- =============================================

-- Estados de Citas
CREATE TABLE AppointmentStatuses (
    StatusId INT PRIMARY KEY AUTO_INCREMENT,
    StatusName VARCHAR(50) NOT NULL UNIQUE,
    Description VARCHAR(255),
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Citas
CREATE TABLE Appointments (
    AppointmentId INT PRIMARY KEY AUTO_INCREMENT,
    TenantId INT NOT NULL,
    ClientId INT NOT NULL,
    ServiceId INT NOT NULL,
    StatusId INT NOT NULL,
    AppointmentDate DATE NOT NULL,
    StartTime TIME NOT NULL,
    EndTime TIME NOT NULL,
    Notes TEXT,
    CancellationReason VARCHAR(500),
    ConfirmedAt DATETIME NULL,
    ConfirmedBy INT NULL,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (TenantId) REFERENCES Tenants(TenantId),
    FOREIGN KEY (ClientId) REFERENCES Clients(ClientId),
    FOREIGN KEY (ServiceId) REFERENCES Services(ServiceId),
    FOREIGN KEY (StatusId) REFERENCES AppointmentStatuses(StatusId),
    FOREIGN KEY (ConfirmedBy) REFERENCES TenantUsers(UserId),
    CHECK (EndTime > StartTime),
    INDEX idx_appointments_tenant (TenantId),
    INDEX idx_appointments_client (ClientId),
    INDEX idx_appointments_service (ServiceId),
    INDEX idx_appointments_date (AppointmentDate)
);

-- =============================================
-- DATOS INICIALES
-- =============================================

-- Insertar Planes de Suscripción
INSERT INTO SubscriptionPlans (PlanName, Description, MonthlyPrice, AnnualPrice, MaxUsers, MaxAppointmentsPerMonth, HasReports, HasNotifications, HasCustomBranding, IsActive)
VALUES 
    ('Básico', 'Plan básico para pequeños negocios', 29.99, 299.99, 3, 100, 0, 1, 0, 1),
    ('Profesional', 'Plan profesional con reportes avanzados', 59.99, 599.99, 10, 500, 1, 1, 1, 1),
    ('Empresarial', 'Plan empresarial ilimitado', 99.99, 999.99, 999, 9999, 1, 1, 1, 1);

-- Insertar Estados de Citas
INSERT INTO AppointmentStatuses (StatusName, Description)
VALUES 
    ('Pendiente', 'Cita pendiente de confirmación'),
    ('Confirmada', 'Cita confirmada'),
    ('En Progreso', 'Cita en progreso'),
    ('Completada', 'Cita completada'),
    ('Cancelada', 'Cita cancelada'),
    ('No Asistió', 'Cliente no asistió');

-- Insertar Tenant de ejemplo (Barbería El Elegante)
INSERT INTO Tenants (BusinessName, BusinessType, ContactEmail, ContactPhone, Address, City, Country, IsActive)
VALUES ('Barbería El Elegante', 'Barbería', 'contacto@elegante.com', '809-555-0100', 'Av. Principal 123', 'Santo Domingo', 'República Dominicana', 1);

-- Insertar Suscripción para el tenant
INSERT INTO Subscriptions (TenantId, PlanId, StartDate, Status, BillingCycle, Amount, NextBillingDate)
VALUES (1, 2, NOW(), 'Active', 'Monthly', 59.99, DATE_ADD(NOW(), INTERVAL 30 DAY));

-- Insertar Usuario Admin del Tenant (contraseña: Admin123!)
INSERT INTO TenantUsers (TenantId, Email, PasswordHash, FirstName, LastName, Phone, Role, IsActive)
VALUES (1, 'admin@elegante.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Juan', 'Pérez', '809-555-0101', 'Admin', 1);

-- Insertar Categorías de Servicios
INSERT INTO ServiceCategories (TenantId, CategoryName, Description, IsActive)
VALUES 
    (1, 'Cortes de Cabello', 'Servicios de corte y estilizado', 1),
    (1, 'Barbería', 'Servicios de barbería tradicional', 1),
    (1, 'Tratamientos', 'Tratamientos capilares especiales', 1);

-- Insertar Servicios
INSERT INTO Services (TenantId, CategoryId, ServiceName, Description, DurationMinutes, Price, IsActive)
VALUES 
    (1, 1, 'Corte Clásico', 'Corte de cabello clásico', 30, 300.00, 1),
    (1, 1, 'Corte Moderno', 'Corte de cabello con estilo moderno', 45, 450.00, 1),
    (1, 2, 'Afeitado Tradicional', 'Afeitado con navaja tradicional', 30, 350.00, 1),
    (1, 2, 'Arreglo de Barba', 'Arreglo y diseño de barba', 20, 250.00, 1);

-- Insertar Horarios (Lunes a Viernes 9:00 AM - 6:00 PM)
INSERT INTO Schedules (TenantId, DayOfWeek, StartTime, EndTime, IsActive)
VALUES 
    (1, 1, '09:00:00', '18:00:00', 1),
    (1, 2, '09:00:00', '18:00:00', 1),
    (1, 3, '09:00:00', '18:00:00', 1),
    (1, 4, '09:00:00', '18:00:00', 1),
    (1, 5, '09:00:00', '18:00:00', 1);

-- Insertar Cliente de ejemplo (contraseña: Cliente123!)
INSERT INTO Clients (Email, PasswordHash, FirstName, LastName, Phone, IsActive)
VALUES ('cliente@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos', 'Rodríguez', '809-555-0200', 1);
