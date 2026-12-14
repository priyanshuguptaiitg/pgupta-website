package com.example.BugTrackingSystem.controller;

import com.example.BugTrackingSystem.model.User;
import com.example.BugTrackingSystem.repository.UserRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

/**
 * Minimal login endpoint: checks email + password against the users table.
 * Demo-grade by design — plaintext passwords, no tokens or sessions (see README).
 */
@RestController
@RequestMapping("/user")
public class AuthController {

    @Autowired
    UserRepository userRepository;

    @PostMapping("/login")
    public ResponseEntity<User> login(@RequestBody User credentials)
    {
        try {
            User user = userRepository.findByEmail(credentials.getEmail());
            if (user != null && user.getPassword().equals(credentials.getPassword())) {
                user.setPassword(null); // don't echo the password back
                return new ResponseEntity<>(user, HttpStatus.OK);
            }
            return new ResponseEntity<>(HttpStatus.UNAUTHORIZED);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
