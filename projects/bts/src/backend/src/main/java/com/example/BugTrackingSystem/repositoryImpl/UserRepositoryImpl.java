package com.example.BugTrackingSystem.repositoryImpl;

import com.example.BugTrackingSystem.model.User;
import com.example.BugTrackingSystem.repository.UserRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.dao.IncorrectResultSizeDataAccessException;
import org.springframework.jdbc.core.BeanPropertyRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public class UserRepositoryImpl implements UserRepository {

    @Autowired
    private JdbcTemplate jdbcTemplate;

    @Override
    public int saveUser(User user)
    {
        return jdbcTemplate.update("INSERT INTO users(user_id,user_name,email,password,user_type) VALUES(?,?,?,?,?)",
                new Object[]{user.getUserId(), user.getUserName(), user.getEmail(), user.getPassword(),user.getUserType().getValue()});
    }

    @Override
    public List<User> showAllUsers()
    {
        return jdbcTemplate.query("SELECT * FROM users", BeanPropertyRowMapper.newInstance(User.class));
    }

    @Override
    public User findUserById(Long userId)
    {
        try{
            User user = jdbcTemplate.queryForObject("SELECT * FROM users WHERE user_id=?",BeanPropertyRowMapper.newInstance(User.class),userId);
            return user;
        }
        catch(IncorrectResultSizeDataAccessException e)
        {
            return null;
        }
    }

    @Override
    public User findByEmail(String email)
    {
        try{
            List<User> users = jdbcTemplate.query("SELECT * FROM users WHERE email=?", BeanPropertyRowMapper.newInstance(User.class), email);
            return users.isEmpty() ? null : users.get(0);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return null;
        }
    }

    @Override
    public int updateUser(User user)
    {
        try{
            return jdbcTemplate.update("UPDATE users SET email=?,password=?,user_type=? WHERE user_id=?",new Object[]{user.getEmail(),user.getPassword(),
            user.getUserType().getValue(),user.getUserId()});
        }
        catch(Exception e)
        {
            System.out.println(e);
            return 1;
        }
    }

    @Override
    public int deleteUserById(Long userId)
    {
        return jdbcTemplate.update("DELETE FROM users WHERE user_id=?",userId);
    }

    @Override
    public int deleteAllUsers()
    {
        return jdbcTemplate.update("DELETE FROM users");
    }
}
