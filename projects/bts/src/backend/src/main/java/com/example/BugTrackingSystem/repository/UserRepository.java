package com.example.BugTrackingSystem.repository;

import com.example.BugTrackingSystem.model.User;

import java.util.List;

public interface UserRepository {
    public int saveUser(User user);
    public List<User> showAllUsers();
    public User findUserById(Long userId);

    public User findByEmail(String email);

    public int updateUser(User user);

    public int deleteUserById(Long userId);

    public int deleteAllUsers();
}
