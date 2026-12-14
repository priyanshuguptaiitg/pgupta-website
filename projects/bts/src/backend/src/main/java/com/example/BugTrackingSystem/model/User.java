package com.example.BugTrackingSystem.model;

import lombok.AllArgsConstructor;
import lombok.Data;
import lombok.NoArgsConstructor;

import javax.persistence.Entity;
import javax.persistence.GeneratedValue;
import javax.persistence.Id;
import javax.persistence.Table;
import javax.validation.constraints.Email;
import javax.validation.constraints.NotBlank;
import javax.validation.constraints.NotEmpty;

import static javax.persistence.GenerationType.IDENTITY;

@Data
@AllArgsConstructor
@NoArgsConstructor
@Entity
@Table(name = "users")
public class User {
    @Id
    @GeneratedValue(strategy = IDENTITY)
    private long userId;

    @NotBlank(message = "User name is required")
    private String userName;

    @Email
    @NotEmpty(message = "User email is required")
    private String email;

    @NotBlank(message = "Password is required")
    private String password;
    private UserType userType;

    public User(Long userId,String userName, String email,String password, UserType userType) {
        this.userId=userId;
        this.userName=userName;
        this.email=email;
        this.password=password;
        this.userType=userType;
    }
}
