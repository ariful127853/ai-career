export interface User {
  id: number;
  name: string;
  email: string;
  role: 'student' | 'admin';
  is_active: boolean;
  student_profile?: StudentProfile;
}

export interface StudentProfile {
  id: number;
  headline?: string;
  bio?: string;
  phone?: string;
  location?: string;
  university?: string;
  degree_program?: string;
  graduation_year?: number;
  gpa?: string;
  target_role?: string;
  linkedin_url?: string;
  github_url?: string;
  website_url?: string;
  profile_completeness: number;
}

export interface CareerMemory {
  id: number;
  memory_type: 'skill' | 'project' | 'certificate' | 'experience' | 'achievement' | 'goal';
  title: string;
  summary: string;
  status: 'draft' | 'confirmed' | 'archived';
  confidence_score: string;
  confirmed_at?: string;
}

export interface ProjectItem {
  id: number;
  title: string;
  description: string;
  role?: string;
  repo_url?: string;
  live_url?: string;
  is_featured: boolean;
  technologies: string[];
}

export interface CertificateItem {
  id: number;
  title: string;
  issuer: string;
  issue_date: string;
  credential_id?: string;
  credential_url?: string;
}
