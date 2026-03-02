export type Role = "User" | "Admin" | "SuperAdmin";

export type AppUser = {
  id: number;
  fullname: string;
  username: string;
  role: Role;
};

export type LoginResponse = {
  message: string;
  user: AppUser;
};

export type PaginatedResponse<T> = {
  data: T[];
  total: number;
};

export type User = {
  id: number;
  fullname: string;
  username: string;
  role: Role;
  creationdate?: string;
  createdby?: number;
  creationDate?: string;
  createdBy?: number;
};

export type Warvet = {
  id: number;
  fullName: string;
  nationalId: string;
  gender: string;
  pseudonym: string;
  address: string;
  phoneNumber: string;
  accountNumber: string;
  createdBy?: number;
  creationDate?: string;
  isDeceased?: boolean;
  deathCertificateNumber?: string;
};

export type Beneficiary = {
  id: number;
  fullName: string;
  nationalId: string;
  pensionNumber: string;
  address: string;
  phoneNumber: string;
  accountNumber: string;
  createdBy?: number;
  creationDate?: string;
};
