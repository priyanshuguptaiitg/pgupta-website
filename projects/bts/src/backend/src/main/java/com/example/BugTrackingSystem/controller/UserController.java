package com.example.BugTrackingSystem.controller;
import com.example.BugTrackingSystem.model.User;
import com.example.BugTrackingSystem.model.UserType;
import com.example.BugTrackingSystem.repository.UserRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.lang.NonNull;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.*;

import javax.validation.Valid;
import java.util.ArrayList;
import java.util.List;

@RequestMapping("/user")
@RestController
@Controller
public class UserController {

    @Autowired
    UserRepository userRepository;

    @PostMapping("/addUser")
    public ResponseEntity<String> addUser(@Valid @NonNull @RequestBody User user)
    {
        try{
            userRepository.saveUser(new User(user.getUserId(),user.getUserName(),user.getEmail(),user.getPassword(),user.getUserType()));
            return new ResponseEntity<>("User added Successfully", HttpStatus.CREATED);
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(null,HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/AllUsers")
    public ResponseEntity<List<User>> getAllUsers()
    {
        try{
            List<User> users = new ArrayList<User>();
            userRepository.showAllUsers().forEach(users::add);

            if(users.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(users,HttpStatus.OK);
        }
        catch(Exception e)
        {
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/{user_id}")
    public ResponseEntity<User> getUserById(@PathVariable("user_id") Long userId)
    {
        try{
            User user = userRepository.findUserById(userId);
            if(user!=null) return new ResponseEntity<>(user,HttpStatus.OK);
            else{
                System.out.println("Cannot find user");
                return new ResponseEntity<>(HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @PutMapping("/update/{user_id}")
    public ResponseEntity<String> editUserDetails(@PathVariable("user_id") Long userId,@RequestBody User user)
    {
        try{
            User _user = userRepository.findUserById(userId);
            if(_user!=null)
            {
                String email = user.getEmail();
                String password = user.getPassword();
                UserType userType = user.getUserType();

                if(email!=null) _user.setEmail(user.getEmail());
                if(password!=null) _user.setPassword(user.getPassword());
                if(userType!=null) _user.setUserType(user.getUserType());

                userRepository.updateUser(_user);
                return new ResponseEntity<>("User details updated successfully",HttpStatus.OK);
            }
            else {
                return new ResponseEntity<>("Cannot find user",HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/{user_id}")
    public ResponseEntity<String> deleteUser(@PathVariable("user_id") Long userId)
    {
        User user = userRepository.findUserById(userId);
        if(user!=null){
            userRepository.deleteUserById(userId);
            return new ResponseEntity<>("User deleted successfully",HttpStatus.OK);
        }
        else return new ResponseEntity<>("Cannot find user",HttpStatus.NOT_FOUND);
    }

    @DeleteMapping("/delete/AllUsers")
    public ResponseEntity<String> deleteEveryone()
    {
        try {
            userRepository.deleteAllUsers();
            return new ResponseEntity<>("All users deleted successfully", HttpStatus.OK);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
